<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\Surat;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SuratController extends Controller
{
    public const JENIS = ['aktif_kuliah', 'rekomendasi', 'lainnya'];

    private function mahasiswa(Request $request): Mahasiswa
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_if($mahasiswa === null, 403, 'Akun Anda tidak terhubung ke data mahasiswa.');

        return $mahasiswa;
    }

    public function index(Request $request): Response
    {
        $mahasiswa = $this->mahasiswa($request);

        return Inertia::render('Mahasiswa/Surat/Index', [
            'surat' => $mahasiswa->surat()->latest()->get()->map(fn (Surat $s) => [
                'id' => $s->id,
                'jenis' => $s->jenis,
                'keperluan' => $s->keperluan,
                'status' => $s->status,
                'catatan' => $s->catatan,
                'file_url' => $s->file_path ? asset('storage/'.$s->file_path) : null,
                'tanggal' => $s->created_at->toDateString(),
            ]),
            'jenisOptions' => self::JENIS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $mahasiswa = $this->mahasiswa($request);

        $data = $request->validate([
            'jenis' => ['required', Rule::in(self::JENIS)],
            'keperluan' => ['required', 'string', 'max:1000'],
        ]);

        $surat = $mahasiswa->surat()->create([
            'jenis' => $data['jenis'],
            'keperluan' => $data['keperluan'],
            'status' => 'diajukan',
        ]);

        AuditLogger::record('surat.requested', $surat);

        return back()->with('success', 'Pengajuan surat berhasil dikirim.');
    }
}
