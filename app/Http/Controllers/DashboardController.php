<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Kelulusan;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Services\DendaCalculator;
use App\Services\IpCalculator;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $role = $user->role?->slug;

        $data = match ($role) {
            'mahasiswa' => $this->mahasiswaData($user),
            'dosen' => $this->dosenData($user),
            'pimpinan' => $this->statistikData(),
            'staf', 'admin' => $this->adminData(),
            default => [],
        };

        return Inertia::render('Dashboard', [
            'role' => $role,
            'stats' => $data,
        ]);
    }

    private function mahasiswaData($user): array
    {
        $mahasiswa = $user->mahasiswa;
        if (! $mahasiswa) {
            return [];
        }

        $tunggakan = $mahasiswa->tagihan()
            ->where('status', '!=', 'lunas')
            ->get()
            ->sum(fn ($t) => DendaCalculator::totalTagihan($t));

        $krsTerkini = $mahasiswa->krs()->orderByDesc('tahun')->orderBy('semester')->first();

        return [
            'ipk' => IpCalculator::ipk($mahasiswa),
            'total_sks' => IpCalculator::totalSksLulus($mahasiswa),
            'tunggakan' => $tunggakan,
            'krs_status' => $krsTerkini?->status ?? '-',
            'krs_periode' => $krsTerkini ? "{$krsTerkini->semester} {$krsTerkini->tahun}" : null,
        ];
    }

    private function dosenData($user): array
    {
        $dosen = $user->dosen;
        if (! $dosen) {
            return [];
        }

        return [
            'kelas_diampu' => Jadwal::where('dosen_id', $dosen->id)->count(),
            'krs_pending' => Krs::where('status', 'diajukan')
                ->whereHas('mahasiswa', fn ($q) => $q->where('dosen_wali_id', $dosen->id))
                ->count(),
            'mahasiswa_wali' => Mahasiswa::where('dosen_wali_id', $dosen->id)->count(),
        ];
    }

    private function adminData(): array
    {
        return [
            'mahasiswa_aktif' => Mahasiswa::where('status', 'aktif')->count(),
            'total_dosen' => Dosen::count(),
            'total_prodi' => Prodi::count(),
            'total_lulusan' => Kelulusan::count(),
        ];
    }

    private function statistikData(): array
    {
        $perProdi = Prodi::query()
            ->withCount(['mahasiswa as aktif_count' => fn ($q) => $q->where('status', 'aktif')])
            ->get()
            ->map(fn (Prodi $p) => [
                'prodi' => $p->nama,
                'aktif' => $p->aktif_count,
                'rata_ipk' => $this->rataIpkProdi($p),
            ]);

        return [
            'mahasiswa_aktif' => Mahasiswa::where('status', 'aktif')->count(),
            'total_lulusan' => Kelulusan::count(),
            'mahasiswa_do' => Mahasiswa::where('status', 'do')->count(),
            'per_prodi' => $perProdi,
        ];
    }

    private function rataIpkProdi(Prodi $prodi): float
    {
        $mahasiswa = Mahasiswa::where('prodi_id', $prodi->id)->get();
        $ipks = $mahasiswa->map(fn ($m) => IpCalculator::ipk($m))->filter(fn ($v) => $v > 0);

        return $ipks->isEmpty() ? 0.0 : round($ipks->avg(), 2);
    }
}
