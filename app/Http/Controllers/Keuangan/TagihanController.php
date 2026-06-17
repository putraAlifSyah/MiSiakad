<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\Tagihan;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TagihanController extends Controller
{
    private const JENIS = ['spp', 'ukt', 'wisuda', 'denda', 'lainnya'];

    public function index(Request $request): Response
    {
        $tagihan = Tagihan::query()
            ->with('mahasiswa:id,nim,nama')
            ->when($request->string('search')->trim()->value(), fn ($q, $s) => $q
                ->whereHas('mahasiswa', fn ($m) => $m
                    ->where('nama', 'ilike', "%{$s}%")
                    ->orWhere('nim', 'ilike', "%{$s}%")))
            ->when($request->string('status')->value(), fn ($q, $st) => $q->where('status', $st))
            ->when($request->string('semester')->value(), fn ($q, $sm) => $q->where('semester', $sm))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'total_tagihan' => (float) Tagihan::sum('jumlah'),
            'total_lunas' => (float) Tagihan::where('status', 'lunas')->sum('jumlah'),
            'belum_lunas' => (float) Tagihan::where('status', '!=', 'lunas')->sum('jumlah'),
        ];

        return Inertia::render('Keuangan/Tagihan/Index', [
            'tagihan' => $tagihan,
            'summary' => $summary,
            'prodi' => Prodi::orderBy('nama')->get(['id', 'nama']),
            'jenisOptions' => self::JENIS,
            'filters' => $request->only('search', 'status', 'semester'),
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'prodi_id' => ['nullable', Rule::exists('prodi', 'id')],
            'angkatan' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'jenis' => ['required', Rule::in(self::JENIS)],
            'jumlah' => ['required', 'numeric', 'min:0'],
            'due_date' => ['required', 'date'],
        ]);

        $mahasiswa = Mahasiswa::query()
            ->where('status', 'aktif')
            ->when($data['prodi_id'] ?? null, fn ($q, $id) => $q->where('prodi_id', $id))
            ->when($data['angkatan'] ?? null, fn ($q, $a) => $q->where('angkatan', $a))
            ->get(['id']);

        $dibuat = 0;
        foreach ($mahasiswa as $m) {
            $exists = Tagihan::where('mahasiswa_id', $m->id)
                ->where('semester', $data['semester'])
                ->where('tahun', $data['tahun'])
                ->where('jenis', $data['jenis'])
                ->exists();

            if ($exists) {
                continue;
            }

            Tagihan::create([
                'mahasiswa_id' => $m->id,
                'semester' => $data['semester'],
                'tahun' => $data['tahun'],
                'jenis' => $data['jenis'],
                'jumlah' => $data['jumlah'],
                'status' => 'belum_bayar',
                'due_date' => $data['due_date'],
            ]);
            $dibuat++;
        }

        AuditLogger::record('tagihan.generated', null, ['jumlah' => $dibuat, 'jenis' => $data['jenis']]);

        return back()->with('success', "{$dibuat} tagihan berhasil dibuat.");
    }

    public function destroy(Tagihan $tagihan): RedirectResponse
    {
        if ($tagihan->status !== 'belum_bayar') {
            return back()->with('error', 'Tagihan yang sudah dibayar tidak dapat dihapus.');
        }

        AuditLogger::record('tagihan.deleted', $tagihan);
        $tagihan->delete();

        return back()->with('success', 'Tagihan dihapus.');
    }
}
