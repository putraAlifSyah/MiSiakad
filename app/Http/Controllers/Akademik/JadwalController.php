<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\MataKuliah;
use App\Models\Ruang;
use App\Services\AuditLogger;
use App\Services\JadwalConflictChecker;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class JadwalController extends Controller
{
    public const HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    public function index(Request $request): Response
    {
        $jadwal = Jadwal::query()
            ->with(['mataKuliah:id,kode,nama,sks', 'dosen:id,nama', 'ruang:id,nama'])
            ->when($request->string('semester')->value(), fn ($q, $s) => $q->where('semester', $s))
            ->when($request->integer('tahun'), fn ($q, $t) => $q->where('tahun', $t))
            ->when($request->integer('dosen_id'), fn ($q, $d) => $q->where('dosen_id', $d))
            ->when($request->integer('ruang_id'), fn ($q, $r) => $q->where('ruang_id', $r))
            ->orderBy('hari')->orderBy('jam_mulai')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Akademik/Jadwal/Index', [
            'jadwal' => $jadwal,
            'hari' => self::HARI,
            'dosen' => Dosen::orderBy('nama')->get(['id', 'nama']),
            'ruang' => Ruang::orderBy('nama')->get(['id', 'nama']),
            'filters' => $request->only('semester', 'tahun', 'dosen_id', 'ruang_id'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Akademik/Jadwal/Form', [
            'jadwal' => null,
            ...$this->formOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);
        $this->assertNoConflict($data);

        $jadwal = Jadwal::create($data);
        AuditLogger::record('jadwal.created', $jadwal);

        return redirect()->route('akademik.jadwal.index')->with('success', 'Jadwal berhasil dibuat.');
    }

    public function edit(Jadwal $jadwal): Response
    {
        return Inertia::render('Akademik/Jadwal/Form', [
            'jadwal' => $jadwal->only('id', 'mata_kuliah_id', 'dosen_id', 'ruang_id', 'kelas', 'hari', 'jam_mulai', 'jam_selesai', 'semester', 'tahun', 'kuota'),
            ...$this->formOptions(),
        ]);
    }

    public function update(Request $request, Jadwal $jadwal): RedirectResponse
    {
        $data = $this->validateData($request);
        $this->assertNoConflict($data, $jadwal->id);

        $jadwal->update($data);
        AuditLogger::record('jadwal.updated', $jadwal);

        return redirect()->route('akademik.jadwal.index')->with('success', 'Jadwal berhasil diperbarui.');
    }

    public function destroy(Jadwal $jadwal): RedirectResponse
    {
        AuditLogger::record('jadwal.deleted', $jadwal);
        $jadwal->delete();

        return back()->with('success', 'Jadwal berhasil dihapus.');
    }

    public function exportPdf(Request $request)
    {
        $jadwal = Jadwal::query()
            ->with(['mataKuliah:id,kode,nama,sks', 'dosen:id,nama', 'ruang:id,nama'])
            ->when($request->string('semester')->value(), fn ($q, $s) => $q->where('semester', $s))
            ->when($request->integer('tahun'), fn ($q, $t) => $q->where('tahun', $t))
            ->orderBy('hari')->orderBy('jam_mulai')
            ->get();

        return Pdf::loadView('pdf.jadwal', ['jadwal' => $jadwal, 'hari' => self::HARI])
            ->setPaper('a4', 'landscape')
            ->download('jadwal.pdf');
    }

    private function formOptions(): array
    {
        return [
            'mataKuliah' => MataKuliah::orderBy('kode')->get(['id', 'kode', 'nama']),
            'dosen' => Dosen::orderBy('nama')->get(['id', 'nama']),
            'ruang' => Ruang::orderBy('nama')->get(['id', 'nama', 'kapasitas']),
            'hari' => self::HARI,
        ];
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'mata_kuliah_id' => ['required', Rule::exists('mata_kuliah', 'id')],
            'dosen_id' => ['nullable', Rule::exists('dosen', 'id')],
            'ruang_id' => ['nullable', Rule::exists('ruang', 'id')],
            'kelas' => ['required', 'string', 'max:10'],
            'hari' => ['required', 'integer', 'between:1,7'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'kuota' => ['required', 'integer', 'min:1', 'max:500'],
        ]);
    }

    private function assertNoConflict(array $data, ?int $ignoreId = null): void
    {
        $conflicts = JadwalConflictChecker::check($data, $ignoreId);

        if (! empty($conflicts)) {
            throw ValidationException::withMessages(['jam_mulai' => implode(' ', $conflicts)]);
        }
    }
}
