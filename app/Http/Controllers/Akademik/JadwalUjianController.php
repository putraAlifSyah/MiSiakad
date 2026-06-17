<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\JadwalUjian;
use App\Models\MataKuliah;
use App\Models\Ruang;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class JadwalUjianController extends Controller
{
    public function index(Request $request): Response
    {
        $ujian = JadwalUjian::query()
            ->with(['mataKuliah:id,kode,nama', 'ruang:id,nama'])
            ->when($request->string('tipe')->value(), fn ($q, $t) => $q->where('tipe', $t))
            ->when($request->string('semester')->value(), fn ($q, $s) => $q->where('semester', $s))
            ->orderBy('tanggal')->orderBy('jam_mulai')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Akademik/JadwalUjian/Index', [
            'ujian' => $ujian,
            'mataKuliah' => MataKuliah::orderBy('kode')->get(['id', 'kode', 'nama']),
            'ruang' => Ruang::orderBy('nama')->get(['id', 'nama']),
            'filters' => $request->only('tipe', 'semester'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);
        $this->assertNoConflict($data);

        $ujian = JadwalUjian::create($data);
        AuditLogger::record('jadwal_ujian.created', $ujian);

        return back()->with('success', 'Jadwal ujian berhasil dibuat.');
    }

    public function update(Request $request, JadwalUjian $jadwalUjian): RedirectResponse
    {
        $data = $this->validateData($request);
        $this->assertNoConflict($data, $jadwalUjian->id);

        $jadwalUjian->update($data);
        AuditLogger::record('jadwal_ujian.updated', $jadwalUjian);

        return back()->with('success', 'Jadwal ujian berhasil diperbarui.');
    }

    public function destroy(JadwalUjian $jadwalUjian): RedirectResponse
    {
        AuditLogger::record('jadwal_ujian.deleted', $jadwalUjian);
        $jadwalUjian->delete();

        return back()->with('success', 'Jadwal ujian berhasil dihapus.');
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'mata_kuliah_id' => ['required', Rule::exists('mata_kuliah', 'id')],
            'ruang_id' => ['nullable', Rule::exists('ruang', 'id')],
            'tipe' => ['required', Rule::in(['uts', 'uas'])],
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
        ]);
    }

    private function assertNoConflict(array $data, ?int $ignoreId = null): void
    {
        if (empty($data['ruang_id'])) {
            return;
        }

        $conflict = JadwalUjian::query()
            ->where('ruang_id', $data['ruang_id'])
            ->whereDate('tanggal', $data['tanggal'])
            ->where('jam_mulai', '<', $data['jam_selesai'])
            ->where('jam_selesai', '>', $data['jam_mulai'])
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->with('mataKuliah:id,kode')
            ->first();

        if ($conflict) {
            throw ValidationException::withMessages([
                'jam_mulai' => "Ruang bentrok dengan ujian {$conflict->mataKuliah?->kode} ".
                    "({$conflict->jam_mulai}-{$conflict->jam_selesai}).",
            ]);
        }
    }
}
