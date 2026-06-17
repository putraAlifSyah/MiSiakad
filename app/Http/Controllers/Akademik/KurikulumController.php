<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\Kurikulum;
use App\Models\MataKuliah;
use App\Models\Prodi;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class KurikulumController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Akademik/Kurikulum/Index', [
            'kurikulum' => Kurikulum::with('prodi:id,nama')
                ->withCount('mataKuliah')
                ->orderByDesc('tahun_berlaku')
                ->get(),
            'prodi' => Prodi::orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);

        $kurikulum = Kurikulum::create($data);
        AuditLogger::record('kurikulum.created', $kurikulum);

        return back()->with('success', 'Kurikulum berhasil ditambahkan.');
    }

    public function update(Request $request, Kurikulum $kurikulum): RedirectResponse
    {
        $data = $this->validateData($request);

        $kurikulum->update($data);
        AuditLogger::record('kurikulum.updated', $kurikulum);

        return back()->with('success', 'Kurikulum berhasil diperbarui.');
    }

    public function destroy(Kurikulum $kurikulum): RedirectResponse
    {
        AuditLogger::record('kurikulum.deleted', $kurikulum, ['nama' => $kurikulum->nama]);
        $kurikulum->delete();

        return back()->with('success', 'Kurikulum berhasil dihapus.');
    }

    /** Halaman kelola mata kuliah dalam kurikulum. */
    public function show(Kurikulum $kurikulum): Response
    {
        $kurikulum->load(['prodi:id,nama']);
        $attached = $kurikulum->mataKuliah()
            ->orderBy('kurikulum_mk.semester')
            ->orderBy('kode')
            ->get(['mata_kuliah.id', 'kode', 'nama', 'sks'])
            ->map(fn ($mk) => [
                'id' => $mk->id,
                'kode' => $mk->kode,
                'nama' => $mk->nama,
                'sks' => $mk->sks,
                'semester' => $mk->pivot->semester,
            ]);

        return Inertia::render('Akademik/Kurikulum/Kelola', [
            'kurikulum' => [
                ...$kurikulum->only('id', 'nama', 'tahun_berlaku', 'aktif'),
                'prodi' => $kurikulum->prodi,
            ],
            'attached' => $attached,
            'available' => MataKuliah::where('prodi_id', $kurikulum->prodi_id)
                ->whereNotIn('id', $kurikulum->mataKuliah()->pluck('mata_kuliah.id'))
                ->orderBy('kode')
                ->get(['id', 'kode', 'nama']),
        ]);
    }

    public function attachMk(Request $request, Kurikulum $kurikulum): RedirectResponse
    {
        $data = $request->validate([
            'mata_kuliah_id' => [
                'required',
                Rule::exists('mata_kuliah', 'id')->where('prodi_id', $kurikulum->prodi_id),
            ],
            'semester' => ['required', 'integer', 'min:1', 'max:14'],
        ]);

        $kurikulum->mataKuliah()->syncWithoutDetaching([
            $data['mata_kuliah_id'] => ['semester' => $data['semester']],
        ]);

        AuditLogger::record('kurikulum.mk_attached', $kurikulum, $data);

        return back()->with('success', 'Mata kuliah ditambahkan ke kurikulum.');
    }

    public function detachMk(Kurikulum $kurikulum, MataKuliah $mataKuliah): RedirectResponse
    {
        $kurikulum->mataKuliah()->detach($mataKuliah->id);
        AuditLogger::record('kurikulum.mk_detached', $kurikulum, ['mk' => $mataKuliah->kode]);

        return back()->with('success', 'Mata kuliah dikeluarkan dari kurikulum.');
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'prodi_id' => ['required', Rule::exists('prodi', 'id')],
            'tahun_berlaku' => ['required', 'integer', 'min:2000', 'max:2100'],
            'aktif' => ['boolean'],
        ]);
    }
}
