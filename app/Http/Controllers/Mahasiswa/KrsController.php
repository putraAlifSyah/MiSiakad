<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Jadwal;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Services\AuditLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class KrsController extends Controller
{
    public const MAX_SKS = 24;

    private function mahasiswa(Request $request): Mahasiswa
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_if($mahasiswa === null, 403, 'Akun Anda tidak terhubung ke data mahasiswa.');

        return $mahasiswa;
    }

    private function authorizeOwner(Krs $krs, Mahasiswa $mahasiswa): void
    {
        abort_if($krs->mahasiswa_id !== $mahasiswa->id, 403);
    }

    public function index(Request $request): Response
    {
        $mahasiswa = $this->mahasiswa($request);

        return Inertia::render('Mahasiswa/Krs/Index', [
            'mahasiswa' => $mahasiswa->only('id', 'nim', 'nama'),
            'krsList' => $mahasiswa->krs()
                ->withCount('detail')
                ->orderByDesc('tahun')->orderBy('semester')
                ->get(),
            'maxSks' => self::MAX_SKS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $mahasiswa = $this->mahasiswa($request);

        $data = $request->validate([
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
        ]);

        $exists = $mahasiswa->krs()
            ->where('semester', $data['semester'])
            ->where('tahun', $data['tahun'])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'semester' => 'KRS untuk semester & tahun tersebut sudah ada.',
            ]);
        }

        $krs = $mahasiswa->krs()->create([
            'semester' => $data['semester'],
            'tahun' => $data['tahun'],
            'status' => 'draft',
            'dosen_wali_id' => $mahasiswa->dosen_wali_id,
        ]);

        AuditLogger::record('krs.created', $krs);

        return redirect()->route('krs.show', $krs)->with('success', 'KRS dibuat. Silakan tambahkan mata kuliah.');
    }

    public function show(Request $request, Krs $krs): Response
    {
        $mahasiswa = $this->mahasiswa($request);
        $this->authorizeOwner($krs, $mahasiswa);

        $krs->load(['detail.jadwal.mataKuliah:id,kode,nama,sks', 'detail.jadwal.dosen:id,nama', 'detail.jadwal.ruang:id,nama', 'dosenWali:id,nama']);

        $takenJadwalIds = $krs->detail->pluck('jadwal_id');
        $totalSks = $krs->detail->sum(fn ($d) => $d->jadwal?->mataKuliah?->sks ?? 0);

        // Jadwal tersedia: semester+tahun sama, prodi sama, belum diambil di KRS ini.
        $available = Jadwal::query()
            ->where('semester', $krs->semester)
            ->where('tahun', $krs->tahun)
            ->whereNotIn('id', $takenJadwalIds)
            ->whereHas('mataKuliah', fn ($q) => $q->where('prodi_id', $mahasiswa->prodi_id))
            ->with(['mataKuliah:id,kode,nama,sks', 'dosen:id,nama', 'ruang:id,nama'])
            ->withCount(['krsDetail as terisi' => fn ($q) => $q->where('status', 'diambil')])
            ->orderBy('hari')->orderBy('jam_mulai')
            ->get()
            ->map(fn (Jadwal $j) => [
                'id' => $j->id,
                'kode' => $j->mataKuliah?->kode,
                'nama' => $j->mataKuliah?->nama,
                'sks' => $j->mataKuliah?->sks,
                'kelas' => $j->kelas,
                'dosen' => $j->dosen?->nama,
                'ruang' => $j->ruang?->nama,
                'kuota' => $j->kuota,
                'terisi' => $j->terisi,
                'penuh' => $j->terisi >= $j->kuota,
            ]);

        return Inertia::render('Mahasiswa/Krs/Show', [
            'krs' => [
                ...$krs->only('id', 'semester', 'tahun', 'status', 'catatan'),
                'dosen_wali' => $krs->dosenWali?->nama,
                'detail' => $krs->detail->map(fn ($d) => [
                    'id' => $d->id,
                    'kode' => $d->jadwal?->mataKuliah?->kode,
                    'nama' => $d->jadwal?->mataKuliah?->nama,
                    'sks' => $d->jadwal?->mataKuliah?->sks,
                    'kelas' => $d->jadwal?->kelas,
                    'dosen' => $d->jadwal?->dosen?->nama,
                ]),
            ],
            'available' => $available,
            'totalSks' => $totalSks,
            'maxSks' => self::MAX_SKS,
            'editable' => in_array($krs->status, ['draft', 'ditolak'], true),
        ]);
    }

    public function addDetail(Request $request, Krs $krs): RedirectResponse
    {
        $mahasiswa = $this->mahasiswa($request);
        $this->authorizeOwner($krs, $mahasiswa);
        $this->assertEditable($krs);

        $data = $request->validate([
            'jadwal_id' => ['required', Rule::exists('jadwal', 'id')],
        ]);

        $jadwal = Jadwal::with('mataKuliah')->findOrFail($data['jadwal_id']);

        // Validasi: semester/tahun cocok
        if ($jadwal->semester !== $krs->semester || $jadwal->tahun !== $krs->tahun) {
            throw ValidationException::withMessages(['jadwal_id' => 'Jadwal tidak sesuai semester/tahun KRS.']);
        }

        // Validasi: sudah diambil?
        if ($krs->detail()->where('jadwal_id', $jadwal->id)->exists()) {
            throw ValidationException::withMessages(['jadwal_id' => 'Mata kuliah ini sudah diambil.']);
        }

        // Validasi kuota
        $terisi = $jadwal->krsDetail()->where('status', 'diambil')->count();
        if ($terisi >= $jadwal->kuota) {
            throw ValidationException::withMessages(['jadwal_id' => 'Kuota kelas sudah penuh.']);
        }

        // Validasi batas SKS
        $totalSks = $krs->detail()->with('jadwal.mataKuliah')->get()
            ->sum(fn ($d) => $d->jadwal?->mataKuliah?->sks ?? 0);
        if ($totalSks + ($jadwal->mataKuliah->sks ?? 0) > self::MAX_SKS) {
            throw ValidationException::withMessages(['jadwal_id' => 'Melebihi batas '.self::MAX_SKS.' SKS.']);
        }

        // Validasi prasyarat: MK prasyarat harus pernah diambil di KRS yang disetujui
        $unmet = $this->unmetPrasyarat($mahasiswa, $jadwal->mataKuliah);
        if (! empty($unmet)) {
            throw ValidationException::withMessages([
                'jadwal_id' => 'Prasyarat belum terpenuhi: '.implode(', ', $unmet).'.',
            ]);
        }

        $krs->detail()->create(['jadwal_id' => $jadwal->id, 'status' => 'diambil']);
        AuditLogger::record('krs.mk_added', $krs, ['jadwal_id' => $jadwal->id]);

        return back()->with('success', 'Mata kuliah ditambahkan ke KRS.');
    }

    public function removeDetail(Request $request, Krs $krs, int $detailId): RedirectResponse
    {
        $mahasiswa = $this->mahasiswa($request);
        $this->authorizeOwner($krs, $mahasiswa);
        $this->assertEditable($krs);

        $krs->detail()->where('id', $detailId)->delete();
        AuditLogger::record('krs.mk_removed', $krs, ['detail_id' => $detailId]);

        return back()->with('success', 'Mata kuliah dihapus dari KRS.');
    }

    public function submit(Request $request, Krs $krs): RedirectResponse
    {
        $mahasiswa = $this->mahasiswa($request);
        $this->authorizeOwner($krs, $mahasiswa);
        $this->assertEditable($krs);

        if ($krs->detail()->count() === 0) {
            return back()->with('error', 'Tambahkan minimal satu mata kuliah sebelum mengajukan.');
        }

        $krs->update(['status' => 'diajukan', 'catatan' => null]);
        AuditLogger::record('krs.submitted', $krs);

        return redirect()->route('krs.index')->with('success', 'KRS berhasil diajukan ke dosen wali.');
    }

    public function destroy(Request $request, Krs $krs): RedirectResponse
    {
        $mahasiswa = $this->mahasiswa($request);
        $this->authorizeOwner($krs, $mahasiswa);

        if ($krs->status === 'disetujui') {
            return back()->with('error', 'KRS yang sudah disetujui tidak dapat dihapus.');
        }

        AuditLogger::record('krs.deleted', $krs);
        $krs->delete();

        return redirect()->route('krs.index')->with('success', 'KRS dihapus.');
    }

    public function print(Request $request, Krs $krs)
    {
        $mahasiswa = $this->mahasiswa($request);
        $this->authorizeOwner($krs, $mahasiswa);

        abort_if($krs->status !== 'disetujui', 403, 'KRS belum disetujui.');

        $krs->load(['detail.jadwal.mataKuliah:id,kode,nama,sks', 'detail.jadwal.dosen:id,nama', 'dosenWali:id,nama']);
        $mahasiswa->load('prodi:id,nama');

        return Pdf::loadView('pdf.krs', [
            'krs' => $krs,
            'mahasiswa' => $mahasiswa,
            'totalSks' => $krs->detail->sum(fn ($d) => $d->jadwal?->mataKuliah?->sks ?? 0),
        ])->download("krs-{$mahasiswa->nim}-{$krs->semester}-{$krs->tahun}.pdf");
    }

    private function assertEditable(Krs $krs): void
    {
        abort_unless(
            in_array($krs->status, ['draft', 'ditolak'], true),
            403,
            'KRS tidak dapat diubah pada status saat ini.',
        );
    }

    /** @return array<int, string> kode MK prasyarat yang belum terpenuhi */
    private function unmetPrasyarat(Mahasiswa $mahasiswa, $mataKuliah): array
    {
        $prasyarat = $mataKuliah->prasyarat()->get(['mata_kuliah.id', 'kode']);
        if ($prasyarat->isEmpty()) {
            return [];
        }

        // MK yang pernah diambil mahasiswa di KRS berstatus disetujui.
        $taken = DB::table('krs_detail')
            ->join('krs', 'krs.id', '=', 'krs_detail.krs_id')
            ->join('jadwal', 'jadwal.id', '=', 'krs_detail.jadwal_id')
            ->where('krs.mahasiswa_id', $mahasiswa->id)
            ->where('krs.status', 'disetujui')
            ->pluck('jadwal.mata_kuliah_id')
            ->unique();

        return $prasyarat
            ->reject(fn ($p) => $taken->contains($p->id))
            ->pluck('kode')
            ->all();
    }
}
