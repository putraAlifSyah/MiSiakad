<?php

namespace App\Services;

use App\Models\Mahasiswa;

class KelulusanService
{
    public const MIN_SKS = 144;
    public const MIN_IPK = 2.0;

    /** Periksa syarat kelulusan mahasiswa. */
    public static function syarat(Mahasiswa $mahasiswa): array
    {
        $sks = IpCalculator::totalSksLulus($mahasiswa);
        $ipk = IpCalculator::ipk($mahasiswa);
        $tunggakan = (float) $mahasiswa->tagihan()->where('status', '!=', 'lunas')->sum('jumlah');

        $sksOk = $sks >= self::MIN_SKS;
        $ipkOk = $ipk >= self::MIN_IPK;
        $bebasKeuangan = $tunggakan <= 0;

        return [
            'sks' => $sks,
            'min_sks' => self::MIN_SKS,
            'sks_ok' => $sksOk,
            'ipk' => $ipk,
            'min_ipk' => self::MIN_IPK,
            'ipk_ok' => $ipkOk,
            'tunggakan' => $tunggakan,
            'bebas_keuangan' => $bebasKeuangan,
            'eligible' => $sksOk && $ipkOk && $bebasKeuangan,
        ];
    }

    public static function isEligible(Mahasiswa $mahasiswa): bool
    {
        return self::syarat($mahasiswa)['eligible'];
    }
}
