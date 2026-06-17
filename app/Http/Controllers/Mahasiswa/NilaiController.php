<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\Nilai;
use App\Services\IpCalculator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NilaiController extends Controller
{
    private function mahasiswa(Request $request): Mahasiswa
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_if($mahasiswa === null, 403, 'Akun Anda tidak terhubung ke data mahasiswa.');

        return $mahasiswa;
    }

    public function index(Request $request): Response
    {
        $mahasiswa = $this->mahasiswa($request);

        // Daftar semester yang punya nilai
        $semesters = $mahasiswa->nilai()
            ->select('semester', 'tahun')
            ->distinct()
            ->orderByDesc('tahun')->orderBy('semester')
            ->get()
            ->map(fn ($n) => [
                'semester' => $n->semester,
                'tahun' => $n->tahun,
                'ips' => IpCalculator::ips($mahasiswa, $n->semester, $n->tahun),
            ]);

        return Inertia::render('Mahasiswa/Nilai/Index', [
            'mahasiswa' => $mahasiswa->only('id', 'nim', 'nama'),
            'semesters' => $semesters,
            'ipk' => IpCalculator::ipk($mahasiswa),
            'totalSks' => IpCalculator::totalSksLulus($mahasiswa),
        ]);
    }

    public function khs(Request $request, string $semester, int $tahun)
    {
        $mahasiswa = $this->mahasiswa($request);
        $mahasiswa->load('prodi:id,nama');

        $nilai = $this->nilaiQuery($mahasiswa)
            ->where('semester', $semester)
            ->where('tahun', $tahun)
            ->get();

        abort_if($nilai->isEmpty(), 404, 'Tidak ada nilai pada semester tersebut.');

        return Pdf::loadView('pdf.khs', [
            'mahasiswa' => $mahasiswa,
            'semester' => $semester,
            'tahun' => $tahun,
            'nilai' => $nilai,
            'ips' => IpCalculator::ips($mahasiswa, $semester, $tahun),
            'totalSks' => $nilai->sum(fn (Nilai $n) => $n->jadwal?->mataKuliah?->sks ?? 0),
        ])->download("khs-{$mahasiswa->nim}-{$semester}-{$tahun}.pdf");
    }

    public function transkrip(Request $request)
    {
        $mahasiswa = $this->mahasiswa($request);
        $mahasiswa->load('prodi:id,nama');

        $nilai = $this->nilaiQuery($mahasiswa)
            ->orderBy('tahun')->orderBy('semester')
            ->get();

        return Pdf::loadView('pdf.transkrip', [
            'mahasiswa' => $mahasiswa,
            'nilai' => $nilai,
            'ipk' => IpCalculator::ipk($mahasiswa),
            'totalSks' => IpCalculator::totalSksLulus($mahasiswa),
        ])->download("transkrip-{$mahasiswa->nim}.pdf");
    }

    private function nilaiQuery(Mahasiswa $mahasiswa)
    {
        return $mahasiswa->nilai()
            ->whereNotNull('nilai_huruf')
            ->with('jadwal.mataKuliah:id,kode,nama,sks');
    }
}
