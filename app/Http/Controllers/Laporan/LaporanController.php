<?php

namespace App\Http\Controllers\Laporan;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\Nilai;
use App\Models\Prodi;
use App\Services\CsvExporter;
use App\Services\IpCalculator;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    private const HURUF = ['A', 'B+', 'B', 'C+', 'C', 'D', 'E'];
    private const STATUS = ['aktif', 'cuti', 'nonaktif', 'do', 'lulus'];

    public function index(Request $request): Response
    {
        $prodiId = $request->integer('prodi_id') ?: null;
        $angkatan = $request->integer('angkatan') ?: null;

        // Distribusi nilai huruf
        $nilaiQuery = Nilai::query()
            ->whereNotNull('nilai_huruf')
            ->when($prodiId, fn ($q, $id) => $q->whereHas('mahasiswa', fn ($m) => $m->where('prodi_id', $id)))
            ->when($angkatan, fn ($q, $a) => $q->whereHas('mahasiswa', fn ($m) => $m->where('angkatan', $a)));

        $distribusiNilai = collect(self::HURUF)->map(fn ($h) => [
            'huruf' => $h,
            'jumlah' => (clone $nilaiQuery)->where('nilai_huruf', $h)->count(),
        ]);

        // Distribusi status mahasiswa
        $mhsQuery = Mahasiswa::query()
            ->when($prodiId, fn ($q, $id) => $q->where('prodi_id', $id))
            ->when($angkatan, fn ($q, $a) => $q->where('angkatan', $a));

        $distribusiStatus = collect(self::STATUS)->map(fn ($s) => [
            'status' => $s,
            'jumlah' => (clone $mhsQuery)->where('status', $s)->count(),
        ]);

        // Statistik per prodi (rata IPK, jumlah)
        $perProdi = Prodi::query()
            ->when($prodiId, fn ($q, $id) => $q->where('id', $id))
            ->get()
            ->map(function (Prodi $p) use ($angkatan) {
                $mhs = Mahasiswa::where('prodi_id', $p->id)
                    ->when($angkatan, fn ($q, $a) => $q->where('angkatan', $a))
                    ->get();
                $ipks = $mhs->map(fn ($m) => IpCalculator::ipk($m))->filter(fn ($v) => $v > 0);

                return [
                    'prodi' => $p->nama,
                    'total' => $mhs->count(),
                    'lulus' => $mhs->where('status', 'lulus')->count(),
                    'do' => $mhs->where('status', 'do')->count(),
                    'rata_ipk' => $ipks->isEmpty() ? 0 : round($ipks->avg(), 2),
                ];
            });

        return Inertia::render('Laporan/Index', [
            'distribusiNilai' => $distribusiNilai,
            'distribusiStatus' => $distribusiStatus,
            'perProdi' => $perProdi,
            'prodi' => Prodi::orderBy('nama')->get(['id', 'nama']),
            'filters' => ['prodi_id' => $prodiId, 'angkatan' => $angkatan],
            'totalNilai' => $distribusiNilai->sum('jumlah'),
        ]);
    }

    /** Ekspor data mahasiswa + IPK (format ringkas ala PDDIKTI/Forlap). */
    public function pddikti(Request $request): StreamedResponse
    {
        $rows = Mahasiswa::query()
            ->with('prodi:id,nama,kode')
            ->when($request->integer('prodi_id'), fn ($q, $id) => $q->where('prodi_id', $id))
            ->when($request->integer('angkatan'), fn ($q, $a) => $q->where('angkatan', $a))
            ->orderBy('nim')
            ->get()
            ->map(fn (Mahasiswa $m) => [
                $m->nim,
                $m->nama,
                $m->prodi?->kode,
                $m->prodi?->nama,
                $m->angkatan,
                $m->status,
                IpCalculator::totalSksLulus($m),
                number_format(IpCalculator::ipk($m), 2),
            ]);

        return CsvExporter::download(
            'laporan-pddikti.csv',
            ['NIM', 'Nama', 'Kode Prodi', 'Prodi', 'Angkatan', 'Status', 'Total SKS', 'IPK'],
            $rows,
        );
    }
}
