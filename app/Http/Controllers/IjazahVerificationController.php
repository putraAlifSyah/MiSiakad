<?php

namespace App\Http\Controllers;

use App\Models\Kelulusan;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class IjazahVerificationController extends Controller
{
    public function show(Request $request, string $noIjazah): Response
    {
        $kelulusan = Kelulusan::where('no_ijazah', $noIjazah)
            ->with('mahasiswa.prodi:id,nama')
            ->first();

        return Inertia::render('Verifikasi/Ijazah', [
            'valid' => (bool) $kelulusan,
            'data' => $kelulusan ? [
                'no_ijazah' => $kelulusan->no_ijazah,
                'nama' => $kelulusan->mahasiswa?->nama,
                'nim' => $kelulusan->mahasiswa?->nim,
                'prodi' => $kelulusan->mahasiswa?->prodi?->nama,
                'predikat' => $kelulusan->predikat,
                'ipk' => $kelulusan->ipk_akhir,
                'tanggal_lulus' => $kelulusan->tanggal_lulus?->toDateString(),
            ] : null,
        ]);
    }
}
