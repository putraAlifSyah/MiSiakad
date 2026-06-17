<?php

namespace App\Http\Controllers\SDM;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\Prodi;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CsvExporter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DosenController extends Controller
{
    private const JABATAN = ['Tenaga Pengajar', 'Asisten Ahli', 'Lektor', 'Lektor Kepala', 'Guru Besar'];

    public function index(Request $request): Response
    {
        $dosen = $this->filtered($request)
            ->with('prodi:id,nama')
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('SDM/Dosen/Index', [
            'dosen' => $dosen,
            'prodi' => Prodi::orderBy('nama')->get(['id', 'nama']),
            'filters' => $request->only('search', 'prodi_id'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('SDM/Dosen/Create', [
            'prodi' => Prodi::orderBy('nama')->get(['id', 'nama']),
            'jabatanOptions' => self::JABATAN,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'nidn' => ['required', 'string', 'max:30', 'unique:dosen,nidn'],
            'prodi_id' => ['required', Rule::exists('prodi', 'id')],
            'jabatan' => ['nullable', Rule::in(self::JABATAN)],
            'golongan' => ['nullable', 'string', 'max:20'],
        ]);

        $user = User::create([
            'name' => $data['nama'],
            'email' => $data['email'],
            'role_id' => Role::where('slug', 'dosen')->value('id'),
            'is_active' => true,
            'password' => Hash::make('password'),
        ]);

        $dosen = Dosen::create([
            'user_id' => $user->id,
            'nidn' => $data['nidn'],
            'nama' => $data['nama'],
            'prodi_id' => $data['prodi_id'],
            'jabatan' => $data['jabatan'] ?? null,
            'golongan' => $data['golongan'] ?? null,
        ]);

        AuditLogger::record('dosen.created', $dosen, ['nidn' => $dosen->nidn]);

        return redirect()->route('sdm.dosen.index')
            ->with('success', "Dosen berhasil ditambahkan (password awal akun: password).");
    }

    public function edit(Dosen $dosen): Response
    {
        $dosen->load('user:id,email');

        return Inertia::render('SDM/Dosen/Edit', [
            'dosen' => [
                ...$dosen->only('id', 'nidn', 'nama', 'prodi_id', 'jabatan', 'golongan'),
                'email' => $dosen->user?->email,
                'dokumen' => collect($dosen->dokumen ?? [])->map(fn ($d) => [
                    ...$d,
                    'url' => Storage::disk('public')->url($d['path']),
                ])->all(),
            ],
            'prodi' => Prodi::orderBy('nama')->get(['id', 'nama']),
            'jabatanOptions' => self::JABATAN,
        ]);
    }

    public function update(Request $request, Dosen $dosen): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($dosen->user_id)],
            'nidn' => ['required', 'string', 'max:30', Rule::unique('dosen', 'nidn')->ignore($dosen->id)],
            'prodi_id' => ['required', Rule::exists('prodi', 'id')],
            'jabatan' => ['nullable', Rule::in(self::JABATAN)],
            'golongan' => ['nullable', 'string', 'max:20'],
        ]);

        $dosen->update([
            'nidn' => $data['nidn'],
            'nama' => $data['nama'],
            'prodi_id' => $data['prodi_id'],
            'jabatan' => $data['jabatan'] ?? null,
            'golongan' => $data['golongan'] ?? null,
        ]);

        $dosen->user?->update(['name' => $data['nama'], 'email' => $data['email']]);

        AuditLogger::record('dosen.updated', $dosen);

        return redirect()->route('sdm.dosen.index')->with('success', 'Data dosen berhasil diperbarui.');
    }

    public function uploadDokumen(Request $request, Dosen $dosen): RedirectResponse
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(['SK', 'Ijazah', 'Sertifikat', 'Lainnya'])],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $path = $request->file('file')->store('dosen/dokumen', 'public');

        $dokumen = $dosen->dokumen ?? [];
        $dokumen[] = [
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'jenis' => $data['jenis'],
            'nama' => $request->file('file')->getClientOriginalName(),
            'path' => $path,
        ];
        $dosen->update(['dokumen' => $dokumen]);

        AuditLogger::record('dosen.dokumen_uploaded', $dosen, ['jenis' => $data['jenis']]);

        return back()->with('success', 'Dokumen berhasil diunggah.');
    }

    public function deleteDokumen(Dosen $dosen, string $dokumenId): RedirectResponse
    {
        $dokumen = collect($dosen->dokumen ?? []);
        $target = $dokumen->firstWhere('id', $dokumenId);

        if ($target) {
            Storage::disk('public')->delete($target['path']);
            $dosen->update(['dokumen' => $dokumen->reject(fn ($d) => $d['id'] === $dokumenId)->values()->all()]);
            AuditLogger::record('dosen.dokumen_deleted', $dosen);
        }

        return back()->with('success', 'Dokumen berhasil dihapus.');
    }

    public function destroy(Dosen $dosen): RedirectResponse
    {
        foreach ($dosen->dokumen ?? [] as $d) {
            Storage::disk('public')->delete($d['path']);
        }

        AuditLogger::record('dosen.deleted', $dosen, ['nidn' => $dosen->nidn]);
        $dosen->user?->delete();
        $dosen->delete();

        return back()->with('success', 'Dosen berhasil dihapus.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $rows = $this->filtered($request)
            ->with('prodi:id,nama')
            ->orderBy('nama')
            ->get()
            ->map(fn (Dosen $d) => [
                $d->nidn, $d->nama, $d->prodi?->nama, $d->jabatan, $d->golongan,
            ]);

        return CsvExporter::download(
            'dosen.csv',
            ['NIDN', 'Nama', 'Prodi', 'Jabatan', 'Golongan'],
            $rows,
        );
    }

    public function exportPdf(Request $request)
    {
        $dosen = $this->filtered($request)->with('prodi:id,nama')->orderBy('nama')->get();

        return Pdf::loadView('pdf.dosen', ['dosen' => $dosen])->download('dosen.pdf');
    }

    private function filtered(Request $request)
    {
        return Dosen::query()
            ->when($request->string('search')->trim()->value(), function ($q, $search) {
                $q->where(fn ($w) => $w
                    ->where('nama', 'ilike', "%{$search}%")
                    ->orWhere('nidn', 'ilike', "%{$search}%"));
            })
            ->when($request->integer('prodi_id'), fn ($q, $id) => $q->where('prodi_id', $id));
    }
}
