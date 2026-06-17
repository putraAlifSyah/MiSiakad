<?php

namespace App\Http\Controllers;

use App\Models\Pengumuman;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PengumumanController extends Controller
{
    private const TARGETS = ['mahasiswa', 'dosen', 'staf', 'pimpinan'];

    /** Daftar pengumuman yang relevan untuk user (semua role bisa lihat). */
    public function index(Request $request): Response
    {
        $role = $request->user()->role?->slug;

        $pengumuman = Pengumuman::query()
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where(fn ($q) => $q->whereNull('target')->orWhere('target', $role))
            ->with('author:id,name')
            ->latest('published_at')
            ->paginate(10);

        return Inertia::render('Pengumuman/Index', [
            'pengumuman' => $pengumuman,
            'canManage' => in_array($role, ['admin', 'staf'], true),
        ]);
    }

    /** Halaman kelola (admin/staf). */
    public function kelola(): Response
    {
        return Inertia::render('Pengumuman/Kelola', [
            'pengumuman' => Pengumuman::with('author:id,name')->latest()->paginate(15),
            'targetOptions' => self::TARGETS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);

        $pengumuman = Pengumuman::create([
            'user_id' => $request->user()->id,
            'judul' => $data['judul'],
            'isi' => $data['isi'],
            'target' => $data['target'] ?? null,
            'published_at' => ! empty($data['publish']) ? now() : null,
        ]);

        if ($pengumuman->published_at) {
            $this->notify($pengumuman);
        }

        AuditLogger::record('pengumuman.created', $pengumuman);

        return back()->with('success', 'Pengumuman disimpan.');
    }

    public function update(Request $request, Pengumuman $pengumuman): RedirectResponse
    {
        $data = $this->validateData($request);
        $wasPublished = (bool) $pengumuman->published_at;

        $pengumuman->update([
            'judul' => $data['judul'],
            'isi' => $data['isi'],
            'target' => $data['target'] ?? null,
            'published_at' => ! empty($data['publish']) ? ($pengumuman->published_at ?? now()) : null,
        ]);

        if (! $wasPublished && $pengumuman->published_at) {
            $this->notify($pengumuman);
        }

        AuditLogger::record('pengumuman.updated', $pengumuman);

        return back()->with('success', 'Pengumuman diperbarui.');
    }

    public function destroy(Pengumuman $pengumuman): RedirectResponse
    {
        AuditLogger::record('pengumuman.deleted', $pengumuman);
        $pengumuman->delete();

        return back()->with('success', 'Pengumuman dihapus.');
    }

    private function notify(Pengumuman $pengumuman): void
    {
        NotificationService::sendToRole(
            $pengumuman->target,
            'Pengumuman: '.$pengumuman->judul,
            \Illuminate\Support\Str::limit(strip_tags($pengumuman->isi), 120),
            route('pengumuman.index'),
        );
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'isi' => ['required', 'string'],
            'target' => ['nullable', Rule::in(self::TARGETS)],
            'publish' => ['boolean'],
        ]);
    }
}
