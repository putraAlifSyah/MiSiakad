<?php

namespace App\Services;

class NilaiCalculator
{
    /**
     * Hitung nilai akhir (rata-rata berbobot).
     *
     * @param  array<int, array{bobot: int|float, nilai_angka: float|null}>  $komponen
     */
    public static function nilaiAkhir(array $komponen): float
    {
        $totalBobot = 0;
        $jumlah = 0.0;

        foreach ($komponen as $k) {
            $bobot = (float) $k['bobot'];
            $angka = (float) ($k['nilai_angka'] ?? 0);
            $totalBobot += $bobot;
            $jumlah += $bobot * $angka;
        }

        if ($totalBobot <= 0) {
            return 0.0;
        }

        return round($jumlah / $totalBobot, 2);
    }

    public static function huruf(float $nilaiAkhir): string
    {
        return match (true) {
            $nilaiAkhir >= 80 => 'A',
            $nilaiAkhir >= 75 => 'B+',
            $nilaiAkhir >= 70 => 'B',
            $nilaiAkhir >= 65 => 'C+',
            $nilaiAkhir >= 56 => 'C',
            $nilaiAkhir >= 45 => 'D',
            default => 'E',
        };
    }

    public static function mutu(string $huruf): float
    {
        return match ($huruf) {
            'A' => 4.0,
            'B+' => 3.5,
            'B' => 3.0,
            'C+' => 2.5,
            'C' => 2.0,
            'D' => 1.0,
            default => 0.0,
        };
    }

    /** @return array{nilai_akhir: float, huruf: string, mutu: float} */
    public static function evaluate(array $komponen): array
    {
        $akhir = self::nilaiAkhir($komponen);
        $huruf = self::huruf($akhir);

        return [
            'nilai_akhir' => $akhir,
            'huruf' => $huruf,
            'mutu' => self::mutu($huruf),
        ];
    }

    /** Lulus jika huruf bukan E (D ke atas). */
    public static function lulus(string $huruf): bool
    {
        return $huruf !== 'E';
    }
}
