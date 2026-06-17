<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\Pertemuan;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PresensiScanController extends Controller
{
    private function mahasiswa(Request $request): Mahasiswa
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_if($mahasiswa === null, 403, 'Akun Anda tidak terhubung ke data mahasiswa.');

        return $mahasiswa;
    }

    private function isEnrolled(Mahasiswa $mahasiswa, Pertemuan $pertemuan): bool
    {
        return $mahasiswa->krs()
            ->where('status', 'disetujui')
            ->whereHas('detail', fn ($d) => $d
                ->where('jadwal_id', $pertemuan->jadwal_id)
                ->where('status', 'diambil'))
            ->exists();
    }

    public function form(Request $request, string $token): Response
    {
        $mahasiswa = $this->mahasiswa($request);
        $pertemuan = Pertemuan::where('qr_token', $token)
            ->with('jadwal.mataKuliah:id,kode,nama')
            ->first();

        $valid = $pertemuan
            && $pertemuan->qr_expired_at
            && $pertemuan->qr_expired_at->isFuture()
            && $this->isEnrolled($mahasiswa, $pertemuan);

        $sudahHadir = $pertemuan
            ? $pertemuan->presensi()->where('mahasiswa_id', $mahasiswa->id)->where('status', 'hadir')->exists()
            : false;

        return Inertia::render('Mahasiswa/Presensi/Scan', [
            'token' => $token,
            'valid' => $valid,
            'sudahHadir' => $sudahHadir,
            'info' => $pertemuan && $valid ? [
                'mk' => $pertemuan->jadwal?->mataKuliah?->nama,
                'kode' => $pertemuan->jadwal?->mataKuliah?->kode,
                'pertemuan_ke' => $pertemuan->pertemuan_ke,
                'tanggal' => $pertemuan->tanggal->toDateString(),
            ] : null,
            'alasan' => $this->alasanInvalid($pertemuan, $mahasiswa),
        ]);
    }

    public function submit(Request $request, string $token): RedirectResponse
    {
        $mahasiswa = $this->mahasiswa($request);
        $pertemuan = Pertemuan::where('qr_token', $token)->first();

        if (! $pertemuan || ! $pertemuan->qr_expired_at || $pertemuan->qr_expired_at->isPast()) {
            return back()->with('error', 'QR presensi tidak valid atau sudah kedaluwarsa.');
        }

        if (! $this->isEnrolled($mahasiswa, $pertemuan)) {
            return back()->with('error', 'Anda tidak terdaftar pada kelas ini.');
        }

        $pertemuan->presensi()->updateOrCreate(
            ['mahasiswa_id' => $mahasiswa->id],
            ['status' => 'hadir', 'waktu' => now()],
        );

        AuditLogger::record('presensi.self', $pertemuan, ['mahasiswa_id' => $mahasiswa->id]);

        return redirect()->route('krs.index')->with('success', 'Presensi berhasil dicatat. Anda hadir.');
    }

    private function alasanInvalid(?Pertemuan $pertemuan, Mahasiswa $mahasiswa): ?string
    {
        if (! $pertemuan) {
            return 'Token QR tidak ditemukan.';
        }
        if (! $pertemuan->qr_expired_at || $pertemuan->qr_expired_at->isPast()) {
            return 'QR presensi sudah kedaluwarsa.';
        }
        if (! $this->isEnrolled($mahasiswa, $pertemuan)) {
            return 'Anda tidak terdaftar pada kelas ini.';
        }

        return null;
    }
}
