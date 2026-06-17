<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Edom;
use App\Models\Jadwal;
use App\Models\Mahasiswa;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EdomController extends Controller
{
    public const ASPEK = [
        'penguasaan_materi' => 'Penguasaan materi oleh dosen',
        'kejelasan' => 'Kejelasan penyampaian',
        'kedisiplinan' => 'Kedisiplinan & kehadiran dosen',
        'interaksi' => 'Interaksi dengan mahasiswa',
        'penilaian_adil' => 'Keadilan dalam penilaian',
    ];

    private function mahasiswa(Request $request): Mahasiswa
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_if($mahasiswa === null, 403, 'Akun Anda tidak terhubung ke data mahasiswa.');

        return $mahasiswa;
    }

    public function index(Request $request): Response
    {
        $mahasiswa = $this->mahasiswa($request);

        $jadwalIds = $mahasiswa->krs()
            ->where('status', 'disetujui')
            ->with('detail')
            ->get()
            ->flatMap(fn ($krs) => $krs->detail->pluck('jadwal_id'))
            ->unique();

        $sudahIsi = Edom::where('mahasiswa_id', $mahasiswa->id)->pluck('jadwal_id')->all();

        $kelas = Jadwal::whereIn('id', $jadwalIds)
            ->with(['mataKuliah:id,kode,nama', 'dosen:id,nama'])
            ->get()
            ->map(fn (Jadwal $j) => [
                'id' => $j->id,
                'kode' => $j->mataKuliah?->kode,
                'nama' => $j->mataKuliah?->nama,
                'dosen' => $j->dosen?->nama,
                'sudah_isi' => in_array($j->id, $sudahIsi, true),
            ]);

        return Inertia::render('Mahasiswa/Edom/Index', [
            'kelas' => $kelas,
            'aspek' => self::ASPEK,
        ]);
    }

    public function store(Request $request, Jadwal $jadwal): RedirectResponse
    {
        $mahasiswa = $this->mahasiswa($request);

        // Pastikan mahasiswa mengambil jadwal ini (KRS disetujui).
        $enrolled = $mahasiswa->krs()
            ->where('status', 'disetujui')
            ->whereHas('detail', fn ($d) => $d->where('jadwal_id', $jadwal->id))
            ->exists();
        abort_unless($enrolled, 403, 'Anda tidak mengambil kelas ini.');

        $rules = ['komentar' => ['nullable', 'string', 'max:1000'], 'jawaban' => ['required', 'array']];
        foreach (array_keys(self::ASPEK) as $key) {
            $rules["jawaban.$key"] = ['required', 'integer', 'between:1,5'];
        }
        $data = $request->validate($rules);

        Edom::updateOrCreate(
            ['mahasiswa_id' => $mahasiswa->id, 'jadwal_id' => $jadwal->id],
            ['jawaban' => $data['jawaban'], 'komentar' => $data['komentar'] ?? null],
        );

        AuditLogger::record('edom.submitted', $jadwal);

        return back()->with('success', 'Evaluasi dosen berhasil dikirim. Terima kasih!');
    }
}
