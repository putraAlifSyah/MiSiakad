<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Beasiswa;
use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Jadwal;
use App\Models\JadwalUjian;
use App\Models\Kelulusan;
use App\Models\Krs;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Nilai;
use App\Models\Pembayaran;
use App\Models\Pengumuman;
use App\Models\Pertemuan;
use App\Models\Prodi;
use App\Models\Role;
use App\Models\Ruang;
use App\Models\Surat;
use App\Models\Tagihan;
use App\Models\User;
use App\Models\Wisuda;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route as RouteFacade;
use Tests\TestCase;

class SmokeAllPagesTest extends TestCase
{
    use RefreshDatabase;

    private array $users = [];
    private array $params = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
        $this->buildDataset();
    }

    private function buildDataset(): void
    {
        $roleId = fn ($s) => Role::where('slug', $s)->value('id');

        // Users per role
        foreach (['admin', 'pimpinan', 'staf', 'dosen', 'mahasiswa'] as $r) {
            $this->users[$r] = User::factory()->create(['role_id' => $roleId($r)]);
        }

        $fakultas = Fakultas::create(['nama' => 'Teknik', 'kode' => 'FT']);
        $prodi = Prodi::create(['nama' => 'Informatika', 'kode' => 'TIF', 'fakultas_id' => $fakultas->id, 'jenjang' => 'S1']);

        $dosen = Dosen::create(['user_id' => $this->users['dosen']->id, 'nidn' => '0011', 'nama' => 'Dr. Wali', 'prodi_id' => $prodi->id, 'dokumen' => [['id' => 'doc-uuid-1', 'jenis' => 'SK', 'nama' => 'sk.pdf', 'path' => 'dosen/dokumen/sk.pdf']]]);
        $mahasiswa = Mahasiswa::create(['user_id' => $this->users['mahasiswa']->id, 'nim' => '2022010001', 'nama' => 'Andi', 'angkatan' => 2022, 'prodi_id' => $prodi->id, 'dosen_wali_id' => $dosen->id, 'status' => 'aktif']);

        $mkDasar = MataKuliah::create(['kode' => 'TIF100', 'nama' => 'Dasar', 'sks' => 3, 'semester' => 1, 'prodi_id' => $prodi->id, 'jenis' => 'wajib']);
        $mk = MataKuliah::create(['kode' => 'TIF101', 'nama' => 'Algoritma', 'sks' => 3, 'semester' => 2, 'prodi_id' => $prodi->id, 'jenis' => 'wajib']);
        $mk->prasyarat()->attach($mkDasar->id);

        $kurikulum = Kurikulum::create(['nama' => 'Kurikulum 2022', 'prodi_id' => $prodi->id, 'tahun_berlaku' => 2022, 'aktif' => true]);
        $kurikulum->mataKuliah()->attach($mk->id, ['semester' => 2]);

        $ruang = Ruang::create(['nama' => 'R101', 'kapasitas' => 40, 'gedung' => 'A']);
        $jadwal = Jadwal::create(['mata_kuliah_id' => $mk->id, 'dosen_id' => $dosen->id, 'ruang_id' => $ruang->id, 'kelas' => 'A', 'hari' => 1, 'jam_mulai' => '08:00', 'jam_selesai' => '09:40', 'semester' => 'ganjil', 'tahun' => 2026, 'kuota' => 40]);
        $ujian = JadwalUjian::create(['mata_kuliah_id' => $mk->id, 'ruang_id' => $ruang->id, 'tipe' => 'uts', 'tanggal' => '2026-10-20', 'jam_mulai' => '08:00', 'jam_selesai' => '10:00', 'semester' => 'ganjil', 'tahun' => 2026]);

        $krs = $mahasiswa->krs()->create(['semester' => 'ganjil', 'tahun' => 2026, 'status' => 'disetujui', 'dosen_wali_id' => $dosen->id, 'approved_at' => now()]);
        $detail = $krs->detail()->create(['jadwal_id' => $jadwal->id, 'status' => 'diambil']);

        $pertemuan = $jadwal->pertemuan()->create(['pertemuan_ke' => 1, 'tanggal' => '2026-09-01', 'qr_token' => 'SMOKETOKEN123', 'qr_expired_at' => now()->addHour()]);
        $pertemuan->presensi()->create(['mahasiswa_id' => $mahasiswa->id, 'status' => 'hadir', 'waktu' => now()]);

        $nilai = Nilai::create(['mahasiswa_id' => $mahasiswa->id, 'jadwal_id' => $jadwal->id, 'semester' => 'ganjil', 'tahun' => 2026, 'nilai_akhir' => 85, 'nilai_huruf' => 'A', 'bobot' => 4.0, 'locked' => false]);
        $nilai->komponen()->create(['komponen' => 'UTS', 'bobot' => 100, 'nilai_angka' => 85]);

        $tagihan = Tagihan::create(['mahasiswa_id' => $mahasiswa->id, 'semester' => 'ganjil', 'tahun' => 2026, 'jenis' => 'spp', 'jumlah' => 1000000, 'status' => 'lunas', 'due_date' => '2026-09-01']);
        $pembayaran = $tagihan->pembayaran()->create(['jumlah' => 1000000, 'metode' => 'va', 'transaction_id' => 'SIM-SMOKE1', 'status' => 'sukses', 'paid_at' => now()]);
        $beasiswa = Beasiswa::create(['mahasiswa_id' => $mahasiswa->id, 'nama' => 'Bidikmisi', 'jumlah' => 500000, 'semester' => 'ganjil', 'tahun' => 2026]);

        $wisuda = Wisuda::create(['periode' => 'Wisuda I', 'tanggal' => '2026-11-01', 'kuota' => 100, 'biaya' => 500000]);
        $pendaftaran = \App\Models\PendaftaranWisuda::create(['mahasiswa_id' => $mahasiswa->id, 'wisuda_id' => $wisuda->id, 'status' => 'diajukan', 'dokumen' => []]);
        $kelulusan = Kelulusan::create(['mahasiswa_id' => $mahasiswa->id, 'tanggal_lulus' => '2026-11-01', 'ipk_akhir' => 3.8, 'total_sks' => 144, 'predikat' => 'Cum Laude', 'no_ijazah' => '2026/IJZ/TIF/2022010001']);

        $pengumuman = Pengumuman::create(['user_id' => $this->users['staf']->id, 'judul' => 'Tes', 'isi' => 'Isi', 'target' => null, 'published_at' => now()]);
        $surat = Surat::create(['mahasiswa_id' => $mahasiswa->id, 'jenis' => 'aktif_kuliah', 'keperluan' => 'Beasiswa', 'status' => 'diajukan']);
        $notif = AppNotification::create(['user_id' => $this->users['mahasiswa']->id, 'title' => 'Halo', 'message' => 'pesan']);

        $this->params = [
            'user' => $this->users['admin']->id,
            'krs' => $krs->id,
            'jadwal' => $jadwal->id,
            'jadwalUjian' => $ujian->id,
            'pertemuan' => $pertemuan->id,
            'mahasiswa' => $mahasiswa->id,
            'dosen' => $dosen->id,
            'staf' => 1,
            'mataKuliah' => $mk->id,
            'kurikulum' => $kurikulum->id,
            'fakulta' => $fakultas->id,
            'prodi' => $prodi->id,
            'ruang' => $ruang->id,
            'tagihan' => $tagihan->id,
            'pembayaran' => $pembayaran->id,
            'beasiswa' => $beasiswa->id,
            'wisuda' => $wisuda->id,
            'pendaftaran' => $pendaftaran->id,
            'notification' => $notif->id,
            'pengumuman' => $pengumuman->id,
            'surat' => $surat->id,
            'noIjazah' => $kelulusan->no_ijazah,
            'semester' => 'ganjil',
            'tahun' => 2026,
            'token' => 'SMOKETOKEN123',
            'detailId' => $detail->id,
            'dokumenId' => 'doc-uuid-1',
        ];
    }

    /** Semua GET route, untuk tiap role, tidak boleh menghasilkan error 5xx. */
    public function test_no_get_route_returns_server_error_for_any_role(): void
    {
        $failures = [];
        $tested = 0;

        $skipNames = ['mhs.wisuda.ijazah']; // butuh prodi.fakultas relation lengkap & file — diuji terpisah

        foreach (RouteFacade::getRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true)) {
                continue;
            }
            $name = $route->getName();
            $uri = $route->uri();

            // Lewati internal/asset/storage
            if (str_starts_with($uri, '_') || str_starts_with($uri, 'storage') || $uri === 'up') {
                continue;
            }
            if ($name && in_array($name, $skipNames, true)) {
                continue;
            }

            // Resolusi parameter
            $needed = $route->parameterNames();
            $args = [];
            $missing = false;
            foreach ($needed as $p) {
                if (! array_key_exists($p, $this->params)) {
                    $missing = true;
                    break;
                }
                $args[$p] = $this->params[$p];
            }
            if ($missing) {
                continue;
            }

            try {
                $url = $name ? route($name, $args, false) : '/'.$uri;
            } catch (\Throwable $e) {
                continue;
            }

            foreach ($this->users as $role => $user) {
                $tested++;
                $res = $this->actingAs($user)->get($url);
                $status = $res->getStatusCode();
                if ($status >= 500) {
                    $failures[] = "[{$role}] {$status} {$url} (".($name ?? $uri).')';
                }
            }
        }

        $this->assertEmpty(
            $failures,
            "Halaman menghasilkan 5xx:\n".implode("\n", $failures)."\n(total request diuji: {$tested})",
        );

        // Pastikan kita benar-benar menguji banyak route
        $this->assertGreaterThan(150, $tested, 'Terlalu sedikit route teruji.');
    }

    public function test_guest_public_pages_ok(): void
    {
        $this->get(route('verifikasi.ijazah', $this->params['noIjazah']))->assertOk();
        $this->get('/')->assertOk();
        $this->get(route('login'))->assertOk();
    }
}
