<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Fakultas;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FakultasController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Master/Fakultas/Index', [
            'fakultas' => Fakultas::withCount('prodi')->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'kode' => ['required', 'string', 'max:20', 'unique:fakultas,kode'],
        ]);

        $fakultas = Fakultas::create($data);
        AuditLogger::record('fakultas.created', $fakultas);

        return back()->with('success', 'Fakultas berhasil ditambahkan.');
    }

    public function update(Request $request, Fakultas $fakulta): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'kode' => ['required', 'string', 'max:20', Rule::unique('fakultas', 'kode')->ignore($fakulta->id)],
        ]);

        $fakulta->update($data);
        AuditLogger::record('fakultas.updated', $fakulta);

        return back()->with('success', 'Fakultas berhasil diperbarui.');
    }

    public function destroy(Fakultas $fakulta): RedirectResponse
    {
        if ($fakulta->prodi()->exists()) {
            return back()->with('error', 'Tidak dapat menghapus: masih ada program studi.');
        }

        AuditLogger::record('fakultas.deleted', $fakulta, ['nama' => $fakulta->nama]);
        $fakulta->delete();

        return back()->with('success', 'Fakultas berhasil dihapus.');
    }
}
