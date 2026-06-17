<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\Krs;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KrsApprovalController extends Controller
{
    private function dosen(Request $request): Dosen
    {
        $dosen = $request->user()->dosen;
        abort_if($dosen === null, 403, 'Akun Anda tidak terhubung ke data dosen.');

        return $dosen;
    }

    private function authorizeWali(Krs $krs, Dosen $dosen): void
    {
        abort_if($krs->mahasiswa?->dosen_wali_id !== $dosen->id, 403);
    }

    public function index(Request $request): Response
    {
        $dosen = $this->dosen($request);

        $krsList = Krs::query()
            ->whereHas('mahasiswa', fn ($q) => $q->where('dosen_wali_id', $dosen->id))
            ->with(['mahasiswa:id,nim,nama', 'detail.jadwal.mataKuliah:id,sks'])
            ->when($request->string('status')->value(), fn ($q, $s) => $q->where('status', $s))
            ->orderByRaw("CASE status WHEN 'diajukan' THEN 0 ELSE 1 END")
            ->orderByDesc('tahun')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Krs $krs) => [
                'id' => $krs->id,
                'mahasiswa' => $krs->mahasiswa?->only('nim', 'nama'),
                'semester' => $krs->semester,
                'tahun' => $krs->tahun,
                'status' => $krs->status,
                'total_mk' => $krs->detail->count(),
                'total_sks' => $krs->detail->sum(fn ($d) => $d->jadwal?->mataKuliah?->sks ?? 0),
            ]);

        return Inertia::render('Dosen/Krs/Index', [
            'krsList' => $krsList,
            'filters' => $request->only('status'),
        ]);
    }

    public function show(Request $request, Krs $krs): Response
    {
        $dosen = $this->dosen($request);
        $this->authorizeWali($krs, $dosen);

        $krs->load(['mahasiswa:id,nim,nama', 'detail.jadwal.mataKuliah:id,kode,nama,sks', 'detail.jadwal.dosen:id,nama']);

        return Inertia::render('Dosen/Krs/Show', [
            'krs' => [
                ...$krs->only('id', 'semester', 'tahun', 'status', 'catatan'),
                'mahasiswa' => $krs->mahasiswa?->only('nim', 'nama'),
                'total_sks' => $krs->detail->sum(fn ($d) => $d->jadwal?->mataKuliah?->sks ?? 0),
                'detail' => $krs->detail->map(fn ($d) => [
                    'kode' => $d->jadwal?->mataKuliah?->kode,
                    'nama' => $d->jadwal?->mataKuliah?->nama,
                    'sks' => $d->jadwal?->mataKuliah?->sks,
                    'kelas' => $d->jadwal?->kelas,
                    'dosen' => $d->jadwal?->dosen?->nama,
                ]),
            ],
        ]);
    }

    public function approve(Request $request, Krs $krs): RedirectResponse
    {
        $dosen = $this->dosen($request);
        $this->authorizeWali($krs, $dosen);
        $this->assertSubmitted($krs);

        $krs->update([
            'status' => 'disetujui',
            'approved_at' => now(),
            'dosen_wali_id' => $dosen->id,
            'catatan' => null,
        ]);

        AuditLogger::record('krs.approved', $krs);

        if ($userId = $krs->mahasiswa?->user_id) {
            NotificationService::send($userId, 'KRS Disetujui',
                "KRS {$krs->semester} {$krs->tahun} Anda telah disetujui dosen wali.",
                route('krs.index'));
        }

        return redirect()->route('dosen.krs.index')->with('success', 'KRS disetujui.');
    }

    public function reject(Request $request, Krs $krs): RedirectResponse
    {
        $dosen = $this->dosen($request);
        $this->authorizeWali($krs, $dosen);
        $this->assertSubmitted($krs);

        $data = $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
        ]);

        $krs->update(['status' => 'ditolak', 'catatan' => $data['catatan']]);
        AuditLogger::record('krs.rejected', $krs, ['catatan' => $data['catatan']]);

        if ($userId = $krs->mahasiswa?->user_id) {
            NotificationService::send($userId, 'KRS Perlu Revisi',
                "KRS {$krs->semester} {$krs->tahun} dikembalikan: {$data['catatan']}",
                route('krs.index'));
        }

        return redirect()->route('dosen.krs.index')->with('success', 'KRS dikembalikan untuk revisi.');
    }

    private function assertSubmitted(Krs $krs): void
    {
        abort_unless($krs->status === 'diajukan', 403, 'KRS tidak dalam status diajukan.');
    }
}
