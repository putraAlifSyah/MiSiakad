<?php

namespace App\Services;

use App\Models\Mahasiswa;

class NimGenerator
{
    /**
     * Format NIM: {angkatan}{prodi_id 2 digit}{urut 4 digit}.
     * Contoh: 2026 + 01 + 0001 = 2026010001.
     */
    public static function generate(int $angkatan, int $prodiId): string
    {
        $prefix = $angkatan.str_pad((string) $prodiId, 2, '0', STR_PAD_LEFT);

        $last = Mahasiswa::where('nim', 'like', $prefix.'%')
            ->orderByDesc('nim')
            ->value('nim');

        $next = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
