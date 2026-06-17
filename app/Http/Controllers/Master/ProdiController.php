<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Fakultas;
use App\Models\Prodi;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProdiController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Master/Prodi/Index', [
            'prodi' => Prodi::with('fakultas:id,nama')
                ->withCount('mahasiswa')
                ->orderBy('nama')
                ->get(),
            'fakultas' => Fakultas::orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);

        $prodi = Prodi::create($data);
        AuditLogger::record('prodi.created', $prodi);

        return back()->with('success', 'Program studi berhasil ditambahkan.');
    }

    public function update(Request $request, Prodi $prodi): RedirectResponse
    {
        $data = $this->validateData($request, $prodi->id);

        $prodi->update($data);
        AuditLogger::record('prodi.updated', $prodi);

        return back()->with('success', 'Program studi berhasil diperbarui.');
    }

    public function destroy(Prodi $prodi): RedirectResponse
    {
        if ($prodi->mahasiswa()->exists()) {
            return back()->with('error', 'Tidak dapat menghapus: masih ada mahasiswa.');
        }

        AuditLogger::record('prodi.deleted', $prodi, ['nama' => $prodi->nama]);
        $prodi->delete();

        return back()->with('success', 'Program studi berhasil dihapus.');
    }

    private function validateData(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'kode' => ['required', 'string', 'max:20', Rule::unique('prodi', 'kode')->ignore($ignoreId)],
            'fakultas_id' => ['required', Rule::exists('fakultas', 'id')],
            'jenjang' => ['required', Rule::in(['D3', 'S1', 'S2', 'S3'])],
            'akreditasi' => ['nullable', 'string', 'max:10'],
        ]);
    }
}
