<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\Beasiswa;
use App\Models\Mahasiswa;
use App\Models\Tagihan;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BeasiswaController extends Controller
{
    public function index(Request $request): Response
    {
        $beasiswa = Beasiswa::query()
            ->with('mahasiswa:id,nim,nama')
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Keuangan/Beasiswa/Index', [
            'beasiswa' => $beasiswa,
            'mahasiswa' => Mahasiswa::orderBy('nim')->get(['id', 'nim', 'nama']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'mahasiswa_id' => ['required', Rule::exists('mahasiswa', 'id')],
            'nama' => ['required', 'string', 'max:255'],
            'jumlah' => ['required', 'numeric', 'min:0'],
            'semester' => ['nullable', Rule::in(['ganjil', 'genap'])],
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'tagihan_id' => ['nullable', Rule::exists('tagihan', 'id')],
        ]);

        $beasiswa = Beasiswa::create([
            'mahasiswa_id' => $data['mahasiswa_id'],
            'nama' => $data['nama'],
            'jumlah' => $data['jumlah'],
            'semester' => $data['semester'] ?? null,
            'tahun' => $data['tahun'] ?? null,
        ]);

        // Potongan langsung ke tagihan (opsional)
        if (! empty($data['tagihan_id'])) {
            $tagihan = Tagihan::where('id', $data['tagihan_id'])
                ->where('mahasiswa_id', $data['mahasiswa_id'])
                ->where('status', '!=', 'lunas')
                ->first();

            if ($tagihan) {
                $potongan = min((float) $data['jumlah'], (float) $tagihan->jumlah);
                $tagihan->update(['jumlah' => (float) $tagihan->jumlah - $potongan]);
            }
        }

        AuditLogger::record('beasiswa.created', $beasiswa);

        return back()->with('success', 'Beasiswa berhasil ditambahkan.');
    }

    public function destroy(Beasiswa $beasiswa): RedirectResponse
    {
        AuditLogger::record('beasiswa.deleted', $beasiswa);
        $beasiswa->delete();

        return back()->with('success', 'Beasiswa dihapus.');
    }
}
