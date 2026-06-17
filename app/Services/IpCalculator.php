<?php

namespace App\Services;

use App\Models\Mahasiswa;
use App\Models\Nilai;

class IpCalculator
{
    /** Indeks Prestasi Semester. */
    public static function ips(Mahasiswa $mahasiswa, string $semester, int $tahun): float
    {
        $query = $mahasiswa->nilai()
            ->whereNotNull('nilai_huruf')
            ->where('semester', $semester)
            ->where('tahun', $tahun);

        return self::compute($query->with('jadwal.mataKuliah:id,sks')->get());
    }

    /** Indeks Prestasi Kumulatif. */
    public static function ipk(Mahasiswa $mahasiswa): float
    {
        $nilai = $mahasiswa->nilai()
            ->whereNotNull('nilai_huruf')
            ->with('jadwal.mataKuliah:id,sks')
            ->get();

        return self::compute($nilai);
    }

    public static function totalSksLulus(Mahasiswa $mahasiswa): int
    {
        return (int) $mahasiswa->nilai()
            ->whereNotNull('nilai_huruf')
            ->where('nilai_huruf', '!=', 'E')
            ->with('jadwal.mataKuliah:id,sks')
            ->get()
            ->sum(fn (Nilai $n) => $n->jadwal?->mataKuliah?->sks ?? 0);
    }

    /** @param \Illuminate\Support\Collection<int, Nilai> $nilai */
    private static function compute($nilai): float
    {
        $totalSks = 0;
        $totalMutu = 0.0;

        foreach ($nilai as $n) {
            $sks = (int) ($n->jadwal?->mataKuliah?->sks ?? 0);
            $totalSks += $sks;
            $totalMutu += $sks * (float) $n->bobot;
        }

        if ($totalSks <= 0) {
            return 0.0;
        }

        return round($totalMutu / $totalSks, 2);
    }
}
