<?php

namespace App\Services;

use App\Models\Jadwal;

class JadwalConflictChecker
{
    /**
     * Cari konflik jadwal kuliah: ruang atau dosen yang bentrok pada
     * semester+tahun+hari yang sama dengan irisan jam.
     *
     * @return array<int, string> daftar pesan konflik (kosong = aman)
     */
    public static function check(array $data, ?int $ignoreId = null): array
    {
        $overlap = function ($query) use ($data) {
            $query->where('hari', $data['hari'])
                ->where('semester', $data['semester'])
                ->where('tahun', $data['tahun'])
                // irisan waktu: mulai < selesai_lain DAN selesai > mulai_lain
                ->where('jam_mulai', '<', $data['jam_selesai'])
                ->where('jam_selesai', '>', $data['jam_mulai']);
        };

        $conflicts = [];

        if (! empty($data['ruang_id'])) {
            $ruangConflict = Jadwal::query()
                ->where($overlap)
                ->where('ruang_id', $data['ruang_id'])
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->with('mataKuliah:id,kode')
                ->first();

            if ($ruangConflict) {
                $conflicts[] = "Ruang sudah dipakai jadwal {$ruangConflict->mataKuliah?->kode} ".
                    "({$ruangConflict->jam_mulai}-{$ruangConflict->jam_selesai}).";
            }
        }

        if (! empty($data['dosen_id'])) {
            $dosenConflict = Jadwal::query()
                ->where($overlap)
                ->where('dosen_id', $data['dosen_id'])
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->with('mataKuliah:id,kode')
                ->first();

            if ($dosenConflict) {
                $conflicts[] = "Dosen sudah mengajar {$dosenConflict->mataKuliah?->kode} ".
                    "pada jam tersebut ({$dosenConflict->jam_mulai}-{$dosenConflict->jam_selesai}).";
            }
        }

        return $conflicts;
    }
}
