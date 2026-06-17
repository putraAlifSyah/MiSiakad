<?php

namespace App\Http\Controllers\SDM;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\Staf;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CsvExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StafController extends Controller
{
    public function index(Request $request): Response
    {
        $staf = Staf::query()
            ->with('user:id,email')
            ->when($request->string('search')->trim()->value(), function ($q, $search) {
                $q->where(fn ($w) => $w
                    ->where('nama', 'ilike', "%{$search}%")
                    ->orWhere('nip', 'ilike', "%{$search}%"));
            })
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Staf $s) => [
                'id' => $s->id,
                'nip' => $s->nip,
                'nama' => $s->nama,
                'unit' => $s->unit,
                'jabatan' => $s->jabatan,
                'email' => $s->user?->email,
            ]);

        return Inertia::render('SDM/Staf/Index', [
            'staf' => $staf,
            'filters' => $request->only('search'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);

        $user = User::create([
            'name' => $data['nama'],
            'email' => $data['email'],
            'role_id' => Role::where('slug', 'staf')->value('id'),
            'is_active' => true,
            'password' => Hash::make('password'),
        ]);

        $staf = Staf::create([
            'user_id' => $user->id,
            'nip' => $data['nip'],
            'nama' => $data['nama'],
            'unit' => $data['unit'] ?? null,
            'jabatan' => $data['jabatan'] ?? null,
        ]);

        AuditLogger::record('staf.created', $staf, ['nip' => $staf->nip]);

        return back()->with('success', 'Staf berhasil ditambahkan (password awal akun: password).');
    }

    public function update(Request $request, Staf $staf): RedirectResponse
    {
        $data = $this->validateData($request, $staf);

        $staf->update([
            'nip' => $data['nip'],
            'nama' => $data['nama'],
            'unit' => $data['unit'] ?? null,
            'jabatan' => $data['jabatan'] ?? null,
        ]);

        $staf->user?->update(['name' => $data['nama'], 'email' => $data['email']]);

        AuditLogger::record('staf.updated', $staf);

        return back()->with('success', 'Data staf berhasil diperbarui.');
    }

    public function destroy(Staf $staf): RedirectResponse
    {
        AuditLogger::record('staf.deleted', $staf, ['nip' => $staf->nip]);
        $staf->user?->delete();
        $staf->delete();

        return back()->with('success', 'Staf berhasil dihapus.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $rows = Staf::orderBy('nama')->get()->map(fn (Staf $s) => [
            $s->nip, $s->nama, $s->unit, $s->jabatan,
        ]);

        return CsvExporter::download('staf.csv', ['NIP', 'Nama', 'Unit', 'Jabatan'], $rows);
    }

    private function validateData(Request $request, ?Staf $staf = null): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($staf?->user_id)],
            'nip' => ['required', 'string', 'max:30', Rule::unique('staf', 'nip')->ignore($staf?->id)],
            'unit' => ['nullable', 'string', 'max:255'],
            'jabatan' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
