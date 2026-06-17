<?php

namespace App\Http\Controllers\Wisuda;

use App\Http\Controllers\Controller;
use App\Models\Kelulusan;
use App\Models\PendaftaranWisuda;
use App\Models\Wisuda;
use App\Services\AuditLogger;
use App\Services\IpCalculator;
use App\Services\KelulusanService;
use App\Services\PredikatCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class WisudaController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Wisuda/Index', [
            'wisuda' => Wisuda::withCount('pendaftaran')
                ->orderByDesc('tanggal')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);
        $wisuda = Wisuda::create($data);
        AuditLogger::record('wisuda.created', $wisuda);

        return back()->with('success', 'Periode wisuda ditambahkan.');
    }

    public function update(Request $request, Wisuda $wisuda): RedirectResponse
    {
        $data = $this->validateData($request);
        $wisuda->update($data);
        AuditLogger::record('wisuda.updated', $wisuda);

        return back()->with('success', 'Periode wisuda diperbarui.');
    }

    public function destroy(Wisuda $wisuda): RedirectResponse
    {
        if ($wisuda->pendaftaran()->exists()) {
            return back()->with('error', 'Tidak dapat menghapus: sudah ada pendaftar.');
        }

        AuditLogger::record('wisuda.deleted', $wisuda);
        $wisuda->delete();

        return back()->with('success', 'Periode wisuda dihapus.');
    }

    public function pendaftaran(Wisuda $wisuda): Response
    {
        $pendaftaran = $wisuda->pendaftaran()
            ->with('mahasiswa:id,nim,nama,prodi_id')
            ->get()
            ->map(fn (PendaftaranWisuda $p) => [
                'id' => $p->id,
                'nim' => $p->mahasiswa?->nim,
                'nama' => $p->mahasiswa?->nama,
                'status' => $p->status,
                'dokumen' => $p->dokumen ?? [],
                'syarat' => KelulusanService::syarat($p->mahasiswa),
            ]);

        return Inertia::render('Wisuda/Pendaftaran', [
            'wisuda' => $wisuda->only('id', 'periode', 'tanggal'),
            'pendaftaran' => $pendaftaran,
        ]);
    }

    public function verifikasi(Request $request, PendaftaranWisuda $pendaftaran): RedirectResponse
    {
        $mahasiswa = $pendaftaran->mahasiswa;

        if (! KelulusanService::isEligible($mahasiswa)) {
            return back()->with('error', 'Mahasiswa belum memenuhi syarat kelulusan.');
        }

        DB::transaction(function () use ($pendaftaran, $mahasiswa) {
            $ipk = IpCalculator::ipk($mahasiswa);
            $sks = IpCalculator::totalSksLulus($mahasiswa);

            Kelulusan::updateOrCreate(
                ['mahasiswa_id' => $mahasiswa->id],
                [
                    'tanggal_lulus' => now()->toDateString(),
                    'ipk_akhir' => $ipk,
                    'total_sks' => $sks,
                    'predikat' => PredikatCalculator::predikat($ipk),
                    'no_ijazah' => $this->generateNoIjazah($mahasiswa),
                ],
            );

            $pendaftaran->update(['status' => 'diverifikasi']);
            $mahasiswa->update(['status' => 'lulus']);
        });

        AuditLogger::record('wisuda.verified', $pendaftaran);

        return back()->with('success', 'Pendaftaran diverifikasi & kelulusan dicatat.');
    }

    public function tolak(Request $request, PendaftaranWisuda $pendaftaran): RedirectResponse
    {
        $pendaftaran->update(['status' => 'ditolak']);
        AuditLogger::record('wisuda.rejected', $pendaftaran);

        return back()->with('success', 'Pendaftaran ditolak.');
    }

    private function generateNoIjazah($mahasiswa): string
    {
        $year = now()->format('Y');

        return sprintf('%s/IJZ/%s/%s', $year, $mahasiswa->prodi?->kode ?? 'UMUM', $mahasiswa->nim);
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'periode' => ['required', 'string', 'max:255'],
            'tanggal' => ['nullable', 'date'],
            'kuota' => ['required', 'integer', 'min:0', 'max:100000'],
            'biaya' => ['required', 'numeric', 'min:0'],
        ]);
    }
}
