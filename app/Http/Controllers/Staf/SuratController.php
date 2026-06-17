<?php

namespace App\Http\Controllers\Staf;

use App\Http\Controllers\Controller;
use App\Models\Surat;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SuratController extends Controller
{
    public function index(Request $request): Response
    {
        $surat = Surat::query()
            ->with('mahasiswa:id,nim,nama')
            ->when($request->string('status')->value(), fn ($q, $s) => $q->where('status', $s))
            ->orderByRaw("CASE status WHEN 'diajukan' THEN 0 WHEN 'diproses' THEN 1 ELSE 2 END")
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Surat $s) => [
                'id' => $s->id,
                'nim' => $s->mahasiswa?->nim,
                'nama' => $s->mahasiswa?->nama,
                'jenis' => $s->jenis,
                'keperluan' => $s->keperluan,
                'status' => $s->status,
                'file_url' => $s->file_path ? asset('storage/'.$s->file_path) : null,
            ]);

        return Inertia::render('Staf/Surat/Index', [
            'surat' => $surat,
            'filters' => $request->only('status'),
        ]);
    }

    public function proses(Request $request, Surat $surat): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['diproses', 'selesai', 'ditolak'])],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($request->hasFile('file')) {
            $surat->file_path = $request->file('file')->store('surat', 'public');
        }

        $surat->status = $data['status'];
        $surat->catatan = $data['catatan'] ?? $surat->catatan;
        $surat->save();

        if ($userId = $surat->mahasiswa?->user_id) {
            NotificationService::send($userId, 'Status Surat Diperbarui',
                "Surat {$surat->jenis} Anda: {$surat->status}.",
                route('surat.index'));
        }

        AuditLogger::record('surat.processed', $surat, ['status' => $surat->status]);

        return back()->with('success', 'Status surat diperbarui.');
    }
}
