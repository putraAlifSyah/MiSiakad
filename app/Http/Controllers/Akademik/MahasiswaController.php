<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CsvExporter;
use App\Services\NimGenerator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MahasiswaController extends Controller
{
    private const STATUSES = ['aktif', 'cuti', 'nonaktif', 'do', 'lulus'];

    public function index(Request $request): Response
    {
        $mahasiswa = $this->filtered($request)
            ->with(['prodi:id,nama', 'dosenWali:id,nama'])
            ->orderBy('nim')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Akademik/Mahasiswa/Index', [
            'mahasiswa' => $mahasiswa,
            'prodi' => Prodi::orderBy('nama')->get(['id', 'nama']),
            'statuses' => self::STATUSES,
            'filters' => $request->only('search', 'prodi_id', 'status', 'angkatan'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Akademik/Mahasiswa/Create', [
            'prodi' => Prodi::orderBy('nama')->get(['id', 'nama']),
            'statuses' => self::STATUSES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'angkatan' => ['required', 'integer', 'min:2000', 'max:2100'],
            'prodi_id' => ['required', Rule::exists('prodi', 'id')],
            'status' => ['required', Rule::in(self::STATUSES)],
            'foto' => ['nullable', 'image', 'max:2048'],
        ]);

        $user = User::create([
            'name' => $data['nama'],
            'email' => $data['email'],
            'role_id' => Role::where('slug', 'mahasiswa')->value('id'),
            'is_active' => true,
            'password' => Hash::make('password'),
        ]);

        $fotoPath = $request->file('foto')?->store('mahasiswa/foto', 'public');

        $mahasiswa = Mahasiswa::create([
            'user_id' => $user->id,
            'nim' => NimGenerator::generate((int) $data['angkatan'], (int) $data['prodi_id']),
            'nama' => $data['nama'],
            'angkatan' => $data['angkatan'],
            'prodi_id' => $data['prodi_id'],
            'status' => $data['status'],
            'foto_path' => $fotoPath,
        ]);

        AuditLogger::record('mahasiswa.created', $mahasiswa, ['nim' => $mahasiswa->nim]);

        return redirect()->route('akademik.mahasiswa.index')
            ->with('success', "Mahasiswa berhasil didaftarkan. NIM: {$mahasiswa->nim} (password awal: password).");
    }

    public function edit(Mahasiswa $mahasiswa): Response
    {
        $mahasiswa->load('user:id,email');

        return Inertia::render('Akademik/Mahasiswa/Edit', [
            'mahasiswa' => [
                ...$mahasiswa->only('id', 'nim', 'nama', 'angkatan', 'prodi_id', 'status'),
                'email' => $mahasiswa->user?->email,
                'foto_url' => $mahasiswa->foto_path ? asset('storage/'.$mahasiswa->foto_path) : null,
            ],
            'prodi' => Prodi::orderBy('nama')->get(['id', 'nama']),
            'statuses' => self::STATUSES,
        ]);
    }

    public function update(Request $request, Mahasiswa $mahasiswa): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($mahasiswa->user_id)],
            'angkatan' => ['required', 'integer', 'min:2000', 'max:2100'],
            'prodi_id' => ['required', Rule::exists('prodi', 'id')],
            'status' => ['required', Rule::in(self::STATUSES)],
            'foto' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('foto')) {
            if ($mahasiswa->foto_path) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($mahasiswa->foto_path);
            }
            $mahasiswa->foto_path = $request->file('foto')->store('mahasiswa/foto', 'public');
        }

        $mahasiswa->update([
            'nama' => $data['nama'],
            'angkatan' => $data['angkatan'],
            'prodi_id' => $data['prodi_id'],
            'status' => $data['status'],
            'foto_path' => $mahasiswa->foto_path,
        ]);

        $mahasiswa->user?->update(['name' => $data['nama'], 'email' => $data['email']]);

        AuditLogger::record('mahasiswa.updated', $mahasiswa);

        return redirect()->route('akademik.mahasiswa.index')
            ->with('success', 'Data mahasiswa berhasil diperbarui.');
    }

    public function destroy(Mahasiswa $mahasiswa): RedirectResponse
    {
        if ($mahasiswa->foto_path) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($mahasiswa->foto_path);
        }

        AuditLogger::record('mahasiswa.deleted', $mahasiswa, ['nim' => $mahasiswa->nim]);
        $mahasiswa->user?->delete();
        $mahasiswa->delete();

        return back()->with('success', 'Mahasiswa berhasil dihapus.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $rows = $this->filtered($request)
            ->with('prodi:id,nama')
            ->orderBy('nim')
            ->get()
            ->map(fn (Mahasiswa $m) => [
                $m->nim, $m->nama, $m->angkatan, $m->prodi?->nama, $m->status,
            ]);

        return CsvExporter::download(
            'mahasiswa.csv',
            ['NIM', 'Nama', 'Angkatan', 'Prodi', 'Status'],
            $rows,
        );
    }

    public function exportPdf(Request $request)
    {
        $mahasiswa = $this->filtered($request)
            ->with('prodi:id,nama')
            ->orderBy('nim')
            ->get();

        return Pdf::loadView('pdf.mahasiswa', ['mahasiswa' => $mahasiswa])
            ->download('mahasiswa.pdf');
    }

    private function filtered(Request $request)
    {
        return Mahasiswa::query()
            ->when($request->string('search')->trim()->value(), function ($q, $search) {
                $q->where(fn ($w) => $w
                    ->where('nama', 'ilike', "%{$search}%")
                    ->orWhere('nim', 'ilike', "%{$search}%"));
            })
            ->when($request->integer('prodi_id'), fn ($q, $id) => $q->where('prodi_id', $id))
            ->when($request->string('status')->value(), fn ($q, $s) => $q->where('status', $s))
            ->when($request->integer('angkatan'), fn ($q, $a) => $q->where('angkatan', $a));
    }
}
