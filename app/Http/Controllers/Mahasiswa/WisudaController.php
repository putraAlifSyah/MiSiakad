<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\Wisuda;
use App\Services\AuditLogger;
use App\Services\KelulusanService;
use App\Services\QrGenerator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class WisudaController extends Controller
{
    private function mahasiswa(Request $request): Mahasiswa
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_if($mahasiswa === null, 403, 'Akun Anda tidak terhubung ke data mahasiswa.');

        return $mahasiswa;
    }

    public function index(Request $request): Response
    {
        $mahasiswa = $this->mahasiswa($request);

        $pendaftaran = \App\Models\PendaftaranWisuda::where('mahasiswa_id', $mahasiswa->id)
            ->with('wisuda:id,periode,tanggal')
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'periode' => $p->wisuda?->periode,
                'status' => $p->status,
                'dokumen' => $p->dokumen ?? [],
            ]);

        $kelulusan = \App\Models\Kelulusan::where('mahasiswa_id', $mahasiswa->id)->first();

        return Inertia::render('Mahasiswa/Wisuda/Index', [
            'syarat' => KelulusanService::syarat($mahasiswa),
            'periode' => Wisuda::orderByDesc('tanggal')->get(['id', 'periode', 'tanggal', 'biaya']),
            'pendaftaran' => $pendaftaran,
            'kelulusan' => $kelulusan ? [
                'no_ijazah' => $kelulusan->no_ijazah,
                'predikat' => $kelulusan->predikat,
                'tanggal_lulus' => $kelulusan->tanggal_lulus?->toDateString(),
            ] : null,
        ]);
    }

    public function daftar(Request $request, Wisuda $wisuda): RedirectResponse
    {
        $mahasiswa = $this->mahasiswa($request);

        if (! KelulusanService::isEligible($mahasiswa)) {
            return back()->with('error', 'Anda belum memenuhi syarat kelulusan.');
        }

        $exists = \App\Models\PendaftaranWisuda::where('mahasiswa_id', $mahasiswa->id)
            ->where('wisuda_id', $wisuda->id)
            ->exists();

        if ($exists) {
            return back()->with('error', 'Anda sudah terdaftar pada periode ini.');
        }

        $data = $request->validate([
            'dokumen' => ['required', 'array', 'min:1'],
            'dokumen.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $dokumen = [];
        foreach ($request->file('dokumen') as $file) {
            $path = $file->store('wisuda/dokumen', 'public');
            $dokumen[] = ['nama' => $file->getClientOriginalName(), 'path' => $path];
        }

        $pendaftaran = \App\Models\PendaftaranWisuda::create([
            'mahasiswa_id' => $mahasiswa->id,
            'wisuda_id' => $wisuda->id,
            'status' => 'diajukan',
            'dokumen' => $dokumen,
        ]);

        AuditLogger::record('wisuda.registered', $pendaftaran);

        return back()->with('success', 'Pendaftaran wisuda berhasil diajukan.');
    }

    public function ijazah(Request $request)
    {
        $mahasiswa = $this->mahasiswa($request);
        $mahasiswa->load('prodi.fakultas');
        $kelulusan = \App\Models\Kelulusan::where('mahasiswa_id', $mahasiswa->id)->firstOrFail();

        $verifyUrl = route('verifikasi.ijazah', $kelulusan->no_ijazah);

        return Pdf::loadView('pdf.ijazah', [
            'mahasiswa' => $mahasiswa,
            'kelulusan' => $kelulusan,
            'verifyUrl' => $verifyUrl,
            'qr' => QrGenerator::dataUri($verifyUrl, 140),
        ])->setPaper('a4', 'landscape')->download("ijazah-{$mahasiswa->nim}.pdf");
    }
}
