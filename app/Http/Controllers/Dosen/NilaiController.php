<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Mahasiswa;
use App\Models\Nilai;
use App\Services\AuditLogger;
use App\Services\NilaiCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class NilaiController extends Controller
{
    private function dosen(Request $request): Dosen
    {
        $dosen = $request->user()->dosen;
        abort_if($dosen === null, 403, 'Akun Anda tidak terhubung ke data dosen.');

        return $dosen;
    }

    private function authorizeJadwal(Jadwal $jadwal, Dosen $dosen): void
    {
        abort_if($jadwal->dosen_id !== $dosen->id, 403);
    }

    private function enrolled(Jadwal $jadwal)
    {
        return Mahasiswa::query()
            ->whereHas('krs', fn ($q) => $q
                ->where('status', 'disetujui')
                ->whereHas('detail', fn ($d) => $d
                    ->where('jadwal_id', $jadwal->id)
                    ->where('status', 'diambil')))
            ->orderBy('nim')
            ->get(['id', 'nim', 'nama']);
    }

    public function index(Request $request): Response
    {
        $dosen = $this->dosen($request);

        $jadwal = Jadwal::where('dosen_id', $dosen->id)
            ->with('mataKuliah:id,kode,nama')
            ->withCount(['nilai', 'nilai as locked_count' => fn ($q) => $q->where('locked', true)])
            ->orderByDesc('tahun')->orderBy('semester')
            ->get()
            ->map(fn (Jadwal $j) => [
                'id' => $j->id,
                'kode' => $j->mataKuliah?->kode,
                'nama' => $j->mataKuliah?->nama,
                'kelas' => $j->kelas,
                'semester' => $j->semester,
                'tahun' => $j->tahun,
                'sudah_setup' => $j->nilai_count > 0,
                'locked' => $j->nilai_count > 0 && $j->locked_count === $j->nilai_count,
            ]);

        return Inertia::render('Dosen/Nilai/Index', ['jadwal' => $jadwal]);
    }

    public function show(Request $request, Jadwal $jadwal): Response
    {
        $dosen = $this->dosen($request);
        $this->authorizeJadwal($jadwal, $dosen);
        $jadwal->load('mataKuliah:id,kode,nama,sks');

        $enrolled = $this->enrolled($jadwal);
        $nilaiRows = Nilai::where('jadwal_id', $jadwal->id)
            ->with('komponen')
            ->get()
            ->keyBy('mahasiswa_id');

        // Template komponen diturunkan dari baris nilai pertama.
        $first = $nilaiRows->first();
        $template = $first
            ? $first->komponen->map(fn ($k) => ['komponen' => $k->komponen, 'bobot' => $k->bobot])->values()
            : collect();

        $locked = $nilaiRows->isNotEmpty() && $nilaiRows->every(fn ($n) => $n->locked);

        $rows = $enrolled->map(function ($m) use ($nilaiRows) {
            $nilai = $nilaiRows->get($m->id);
            $scores = [];
            if ($nilai) {
                foreach ($nilai->komponen as $k) {
                    $scores[$k->komponen] = $k->nilai_angka;
                }
            }

            return [
                'mahasiswa_id' => $m->id,
                'nim' => $m->nim,
                'nama' => $m->nama,
                'scores' => $scores,
                'nilai_akhir' => $nilai?->nilai_akhir,
                'huruf' => $nilai?->nilai_huruf,
            ];
        });

        return Inertia::render('Dosen/Nilai/Show', [
            'jadwal' => [
                'id' => $jadwal->id,
                'kode' => $jadwal->mataKuliah?->kode,
                'nama' => $jadwal->mataKuliah?->nama,
                'kelas' => $jadwal->kelas,
            ],
            'template' => $template,
            'rows' => $rows,
            'locked' => $locked,
            'sudahSetup' => $template->isNotEmpty(),
        ]);
    }

    public function setupKomponen(Request $request, Jadwal $jadwal): RedirectResponse
    {
        $dosen = $this->dosen($request);
        $this->authorizeJadwal($jadwal, $dosen);
        $this->assertNotLocked($jadwal);

        $data = $request->validate([
            'komponen' => ['required', 'array', 'min:1'],
            'komponen.*.komponen' => ['required', 'string', 'max:50'],
            'komponen.*.bobot' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $totalBobot = collect($data['komponen'])->sum('bobot');
        if ($totalBobot !== 100) {
            throw ValidationException::withMessages(['komponen' => 'Total bobot harus 100% (saat ini '.$totalBobot.'%).']);
        }

        $enrolled = $this->enrolled($jadwal);

        DB::transaction(function () use ($enrolled, $jadwal, $data) {
            foreach ($enrolled as $m) {
                $nilai = Nilai::firstOrCreate(
                    ['mahasiswa_id' => $m->id, 'jadwal_id' => $jadwal->id],
                    ['semester' => $jadwal->semester, 'tahun' => $jadwal->tahun],
                );

                // Pertahankan nilai angka lama berdasarkan nama komponen.
                $old = $nilai->komponen->pluck('nilai_angka', 'komponen');
                $nilai->komponen()->delete();

                foreach ($data['komponen'] as $k) {
                    $nilai->komponen()->create([
                        'komponen' => $k['komponen'],
                        'bobot' => $k['bobot'],
                        'nilai_angka' => $old[$k['komponen']] ?? null,
                    ]);
                }

                $this->recompute($nilai->fresh('komponen'));
            }
        });

        AuditLogger::record('nilai.komponen_setup', $jadwal, ['komponen' => count($data['komponen'])]);

        return back()->with('success', 'Komponen nilai disimpan untuk '.$enrolled->count().' mahasiswa.');
    }

    public function save(Request $request, Jadwal $jadwal): RedirectResponse
    {
        $dosen = $this->dosen($request);
        $this->authorizeJadwal($jadwal, $dosen);
        $this->assertNotLocked($jadwal);

        $data = $request->validate([
            'rows' => ['required', 'array'],
            'rows.*.mahasiswa_id' => ['required', Rule::exists('mahasiswa', 'id')],
            'rows.*.scores' => ['array'],
            'rows.*.scores.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        DB::transaction(function () use ($data, $jadwal) {
            foreach ($data['rows'] as $row) {
                $nilai = Nilai::where('jadwal_id', $jadwal->id)
                    ->where('mahasiswa_id', $row['mahasiswa_id'])
                    ->with('komponen')
                    ->first();

                if (! $nilai) {
                    continue;
                }

                foreach ($nilai->komponen as $k) {
                    if (array_key_exists($k->komponen, $row['scores'] ?? [])) {
                        $k->update(['nilai_angka' => $row['scores'][$k->komponen]]);
                    }
                }

                $this->recompute($nilai->fresh('komponen'));
            }
        });

        AuditLogger::record('nilai.saved', $jadwal);

        return back()->with('success', 'Nilai berhasil disimpan.');
    }

    public function lock(Request $request, Jadwal $jadwal): RedirectResponse
    {
        $dosen = $this->dosen($request);
        $this->authorizeJadwal($jadwal, $dosen);

        $count = Nilai::where('jadwal_id', $jadwal->id)->count();
        if ($count === 0) {
            return back()->with('error', 'Belum ada nilai untuk dikunci.');
        }

        Nilai::where('jadwal_id', $jadwal->id)->update(['locked' => true]);
        AuditLogger::record('nilai.locked', $jadwal);

        return back()->with('success', 'Nilai dikunci. Tidak dapat diubah lagi.');
    }

    private function recompute(Nilai $nilai): void
    {
        $komponen = $nilai->komponen->map(fn ($k) => [
            'bobot' => $k->bobot,
            'nilai_angka' => $k->nilai_angka,
        ])->all();

        // Hanya hitung jika semua komponen sudah terisi.
        $semuaTerisi = $nilai->komponen->every(fn ($k) => $k->nilai_angka !== null);

        if (! $semuaTerisi) {
            $nilai->update(['nilai_akhir' => null, 'nilai_huruf' => null, 'bobot' => null]);

            return;
        }

        $eval = NilaiCalculator::evaluate($komponen);
        $nilai->update([
            'nilai_akhir' => $eval['nilai_akhir'],
            'nilai_huruf' => $eval['huruf'],
            'bobot' => $eval['mutu'],
        ]);
    }

    private function assertNotLocked(Jadwal $jadwal): void
    {
        $locked = Nilai::where('jadwal_id', $jadwal->id)->where('locked', true)->exists();
        abort_if($locked, 403, 'Nilai sudah dikunci dan tidak dapat diubah.');
    }
}
