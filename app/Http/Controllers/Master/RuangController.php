<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Ruang;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RuangController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Master/Ruang/Index', [
            'ruang' => Ruang::orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);
        $ruang = Ruang::create($data);
        AuditLogger::record('ruang.created', $ruang);

        return back()->with('success', 'Ruang berhasil ditambahkan.');
    }

    public function update(Request $request, Ruang $ruang): RedirectResponse
    {
        $data = $this->validateData($request);
        $ruang->update($data);
        AuditLogger::record('ruang.updated', $ruang);

        return back()->with('success', 'Ruang berhasil diperbarui.');
    }

    public function destroy(Ruang $ruang): RedirectResponse
    {
        if ($ruang->jadwal()->exists()) {
            return back()->with('error', 'Tidak dapat menghapus: ruang masih dipakai jadwal.');
        }

        AuditLogger::record('ruang.deleted', $ruang, ['nama' => $ruang->nama]);
        $ruang->delete();

        return back()->with('success', 'Ruang berhasil dihapus.');
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'kapasitas' => ['required', 'integer', 'min:0', 'max:1000'],
            'gedung' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
