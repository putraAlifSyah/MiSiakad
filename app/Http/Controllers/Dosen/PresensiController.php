<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Mahasiswa;
use App\Models\Pertemuan;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PresensiController extends Controller
{
    public const MIN_KEHADIRAN = 75; // persen
    private const STATUS = ['hadir', 'izin', 'sakit', 'alpha'];

    private function dosen(Request $request): Dosen
    {
        $dosen = $request->user()->dosen;
        abort_if($dosen === null, 403, 'Akun Anda tidak terhubung ke data dosen.');

        return $dosen;
    }

    private function authorizeJadwal(Jadwal $jadwal, Dosen $dosen): void
    {
        abort_if($jadwal->dosen_id !== $dosen->id, 403);
    }

    /** Mahasiswa yang mengambil jadwal ini (KRS disetujui). */
    private function enrolled(Jadwal $jadwal)
    {
        return Mahasiswa::query()
            ->whereHas('krs', fn ($q) => $q
                ->where('status', 'disetujui')
                ->whereHas('detail', fn ($d) => $d
                    ->where('jadwal_id', $jadwal->id)
                    ->where('status', 'diambil')))
            ->orderBy('nim')
            ->get(['id', 'nim', 'nama']);
    }

    public function index(Request $request): Response
    {
        $dosen = $this->dosen($request);

        $jadwal = Jadwal::where('dosen_id', $dosen->id)
            ->with('mataKuliah:id,kode,nama')
            ->withCount('pertemuan')
            ->orderByDesc('tahun')->orderBy('semester')
            ->get()
            ->map(fn (Jadwal $j) => [
                'id' => $j->id,
                'kode' => $j->mataKuliah?->kode,
                'nama' => $j->mataKuliah?->nama,
                'kelas' => $j->kelas,
                'semester' => $j->semester,
                'tahun' => $j->tahun,
                'pertemuan_count' => $j->pertemuan_count,
            ]);

        return Inertia::render('Dosen/Presensi/Index', ['jadwal' => $jadwal]);
    }

    public function showJadwal(Request $request, Jadwal $jadwal): Response
    {
        $dosen = $this->dosen($request);
        $this->authorizeJadwal($jadwal, $dosen);

        $jadwal->load('mataKuliah:id,kode,nama');
        $pertemuan = $jadwal->pertemuan()
            ->withCount(['presensi as hadir_count' => fn ($q) => $q->where('status', 'hadir')])
            ->orderBy('pertemuan_ke')
            ->get();

        $enrolled = $this->enrolled($jadwal);
        $rekap = $this->rekap($jadwal, $enrolled);

        return Inertia::render('Dosen/Presensi/Jadwal', [
            'jadwal' => [
                'id' => $jadwal->id,
                'kode' => $jadwal->mataKuliah?->kode,
                'nama' => $jadwal->mataKuliah?->nama,
                'kelas' => $jadwal->kelas,
                'semester' => $jadwal->semester,
                'tahun' => $jadwal->tahun,
            ],
            'pertemuan' => $pertemuan,
            'rekap' => $rekap,
            'minKehadiran' => self::MIN_KEHADIRAN,
        ]);
    }

    public function storePertemuan(Request $request, Jadwal $jadwal): RedirectResponse
    {
        $dosen = $this->dosen($request);
        $this->authorizeJadwal($jadwal, $dosen);

        $data = $request->validate([
            'pertemuan_ke' => ['required', 'integer', 'min:1', 'max:32'],
            'tanggal' => ['required', 'date'],
            'materi' => ['nullable', 'string', 'max:255'],
        ]);

        $pertemuan = $jadwal->pertemuan()->create([
            'pertemuan_ke' => $data['pertemuan_ke'],
            'tanggal' => $data['tanggal'],
            'materi' => $data['materi'] ?? null,
            'qr_token' => Str::random(40),
            'qr_expired_at' => now()->addHours(3),
        ]);

        AuditLogger::record('pertemuan.created', $pertemuan);

        return back()->with('success', 'Pertemuan dibuat. QR presensi aktif 3 jam.');
    }

    public function showPertemuan(Request $request, Pertemuan $pertemuan): Response
    {
        $dosen = $this->dosen($request);
        $jadwal = $pertemuan->jadwal()->with('mataKuliah:id,kode,nama')->first();
        $this->authorizeJadwal($jadwal, $dosen);

        $enrolled = $this->enrolled($jadwal);
        $existing = $pertemuan->presensi()->get()->keyBy('mahasiswa_id');

        $peserta = $enrolled->map(fn ($m) => [
            'mahasiswa_id' => $m->id,
            'nim' => $m->nim,
            'nama' => $m->nama,
            'status' => $existing[$m->id]->status ?? 'alpha',
        ]);

        return Inertia::render('Dosen/Presensi/Pertemuan', [
            'pertemuan' => [
                'id' => $pertemuan->id,
                'pertemuan_ke' => $pertemuan->pertemuan_ke,
                'tanggal' => $pertemuan->tanggal->toDateString(),
                'materi' => $pertemuan->materi,
                'qr_token' => $pertemuan->qr_token,
                'qr_valid' => $pertemuan->qr_expired_at && $pertemuan->qr_expired_at->isFuture(),
            ],
            'jadwal' => [
                'id' => $jadwal->id,
                'kode' => $jadwal->mataKuliah?->kode,
                'nama' => $jadwal->mataKuliah?->nama,
            ],
            'scanUrl' => route('presensi.scan', $pertemuan->qr_token),
            'peserta' => $peserta,
            'statusOptions' => self::STATUS,
        ]);
    }

    public function savePresensi(Request $request, Pertemuan $pertemuan): RedirectResponse
    {
        $dosen = $this->dosen($request);
        $jadwal = $pertemuan->jadwal;
        $this->authorizeJadwal($jadwal, $dosen);

        $data = $request->validate([
            'presensi' => ['required', 'array'],
            'presensi.*.mahasiswa_id' => ['required', Rule::exists('mahasiswa', 'id')],
            'presensi.*.status' => ['required', Rule::in(self::STATUS)],
        ]);

        foreach ($data['presensi'] as $row) {
            $pertemuan->presensi()->updateOrCreate(
                ['mahasiswa_id' => $row['mahasiswa_id']],
                ['status' => $row['status'], 'waktu' => now()],
            );
        }

        AuditLogger::record('presensi.saved', $pertemuan, ['jumlah' => count($data['presensi'])]);

        return back()->with('success', 'Presensi berhasil disimpan.');
    }

    public function regenerateQr(Request $request, Pertemuan $pertemuan): RedirectResponse
    {
        $dosen = $this->dosen($request);
        $this->authorizeJadwal($pertemuan->jadwal, $dosen);

        $pertemuan->update([
            'qr_token' => Str::random(40),
            'qr_expired_at' => now()->addHours(3),
        ]);

        return back()->with('success', 'QR presensi diperbarui (aktif 3 jam).');
    }

    public function destroyPertemuan(Request $request, Pertemuan $pertemuan): RedirectResponse
    {
        $dosen = $this->dosen($request);
        $jadwal = $pertemuan->jadwal;
        $this->authorizeJadwal($jadwal, $dosen);

        AuditLogger::record('pertemuan.deleted', $pertemuan);
        $pertemuan->delete();

        return redirect()->route('dosen.presensi.jadwal', $jadwal)
            ->with('success', 'Pertemuan dihapus.');
    }

    private function rekap(Jadwal $jadwal, $enrolled): array
    {
        $totalPertemuan = $jadwal->pertemuan()->count();

        return $enrolled->map(function ($m) use ($jadwal, $totalPertemuan) {
            $hadir = \App\Models\Presensi::where('mahasiswa_id', $m->id)
                ->where('status', 'hadir')
                ->whereHas('pertemuan', fn ($q) => $q->where('jadwal_id', $jadwal->id))
                ->count();

            $persen = $totalPertemuan > 0 ? round($hadir / $totalPertemuan * 100) : 0;

            return [
                'nim' => $m->nim,
                'nama' => $m->nama,
                'hadir' => $hadir,
                'total' => $totalPertemuan,
                'persen' => $persen,
                'memenuhi' => $persen >= self::MIN_KEHADIRAN,
            ];
        })->all();
    }
}
