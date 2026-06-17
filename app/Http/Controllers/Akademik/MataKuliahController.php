<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\MataKuliah;
use App\Models\Prodi;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MataKuliahController extends Controller
{
    public function index(Request $request): Response
    {
        $mataKuliah = MataKuliah::query()
            ->with('prodi:id,nama')
            ->withCount('prasyarat')
            ->when($request->string('search')->trim()->value(), function ($q, $search) {
                $q->where(fn ($w) => $w
                    ->where('nama', 'ilike', "%{$search}%")
                    ->orWhere('kode', 'ilike', "%{$search}%"));
            })
            ->when($request->integer('prodi_id'), fn ($q, $id) => $q->where('prodi_id', $id))
            ->orderBy('kode')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Akademik/MataKuliah/Index', [
            'mataKuliah' => $mataKuliah,
            'prodi' => Prodi::orderBy('nama')->get(['id', 'nama']),
            'filters' => $request->only('search', 'prodi_id'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Akademik/MataKuliah/Form', [
            'prodi' => Prodi::orderBy('nama')->get(['id', 'nama']),
            'mataKuliah' => null,
            'availablePrasyarat' => [],
            'selectedPrasyarat' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);

        $mk = MataKuliah::create($data);
        $this->syncPrasyarat($mk, $request);

        AuditLogger::record('matakuliah.created', $mk, ['kode' => $mk->kode]);

        return redirect()->route('akademik.mata-kuliah.index')
            ->with('success', 'Mata kuliah berhasil ditambahkan.');
    }

    public function edit(MataKuliah $mataKuliah): Response
    {
        return Inertia::render('Akademik/MataKuliah/Form', [
            'prodi' => Prodi::orderBy('nama')->get(['id', 'nama']),
            'mataKuliah' => $mataKuliah->only('id', 'kode', 'nama', 'sks', 'semester', 'prodi_id', 'jenis'),
            'availablePrasyarat' => MataKuliah::where('prodi_id', $mataKuliah->prodi_id)
                ->where('id', '!=', $mataKuliah->id)
                ->orderBy('kode')
                ->get(['id', 'kode', 'nama']),
            'selectedPrasyarat' => $mataKuliah->prasyarat()->pluck('mata_kuliah.id'),
        ]);
    }

    public function update(Request $request, MataKuliah $mataKuliah): RedirectResponse
    {
        $data = $this->validateData($request, $mataKuliah->id);

        $mataKuliah->update($data);
        $this->syncPrasyarat($mataKuliah, $request);

        AuditLogger::record('matakuliah.updated', $mataKuliah);

        return redirect()->route('akademik.mata-kuliah.index')
            ->with('success', 'Mata kuliah berhasil diperbarui.');
    }

    public function destroy(MataKuliah $mataKuliah): RedirectResponse
    {
        AuditLogger::record('matakuliah.deleted', $mataKuliah, ['kode' => $mataKuliah->kode]);
        $mataKuliah->delete();

        return back()->with('success', 'Mata kuliah berhasil dihapus.');
    }

    private function validateData(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('mata_kuliah', 'kode')->ignore($ignoreId)],
            'nama' => ['required', 'string', 'max:255'],
            'sks' => ['required', 'integer', 'min:1', 'max:12'],
            'semester' => ['nullable', 'integer', 'min:1', 'max:14'],
            'prodi_id' => ['required', Rule::exists('prodi', 'id')],
            'jenis' => ['required', Rule::in(['wajib', 'pilihan'])],
        ]);
    }

    private function syncPrasyarat(MataKuliah $mk, Request $request): void
    {
        $ids = collect($request->input('prasyarat', []))
            ->filter(fn ($id) => (int) $id !== $mk->id)
            ->values()
            ->all();

        $mk->prasyarat()->sync($ids);
    }
}
