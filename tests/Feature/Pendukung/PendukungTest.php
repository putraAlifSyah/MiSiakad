<?php

namespace Tests\Feature\Pendukung;

use App\Models\AppNotification;
use App\Models\Dosen;
use App\Models\Edom;
use App\Models\Fakultas;
use App\Models\Jadwal;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Pengumuman;
use App\Models\Prodi;
use App\Models\Role;
use App\Models\Ruang;
use App\Models\Surat;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PendukungTest extends TestCase
{
    use RefreshDatabase;

    private Prodi $prodi;
    private Mahasiswa $mahasiswa;
    private User $mhsUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);

        $fakultas = Fakultas::create(['nama' => 'Teknik', 'kode' => 'FT']);
        $this->prodi = Prodi::create(['nama' => 'Informatika', 'kode' => 'TIF', 'fakultas_id' => $fakultas->id, 'jenjang' => 'S1']);
        $this->mhsUser = User::factory()->create(['role_id' => Role::where('slug', 'mahasiswa')->value('id')]);
        $this->mahasiswa = Mahasiswa::create(['user_id' => $this->mhsUser->id, 'nim' => '2026010001', 'nama' => 'Andi', 'angkatan' => 2026, 'prodi_id' => $this->prodi->id, 'status' => 'aktif']);
    }

    private function actingAsRole(string $slug): User
    {
        $user = User::factory()->create(['role_id' => Role::where('slug', $slug)->value('id')]);
        $this->actingAs($user);

        return $user;
    }

    public function test_published_pengumuman_notifies_target_role(): void
    {
        $this->actingAsRole('staf');

        $this->post(route('pengumuman.store'), [
            'judul' => 'Libur Nasional', 'isi' => 'Kampus libur.', 'target' => 'mahasiswa', 'publish' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('pengumuman', ['judul' => 'Libur Nasional']);
        // Mahasiswa kita menerima notifikasi
        $this->assertDatabaseHas('app_notifications', ['user_id' => $this->mhsUser->id]);
    }

    public function test_draft_pengumuman_not_visible(): void
    {
        Pengumuman::create(['judul' => 'Draft', 'isi' => 'x', 'published_at' => null]);

        $this->actingAs($this->mhsUser)
            ->get(route('pengumuman.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('pengumuman.data', 0));
    }

    public function test_mahasiswa_can_request_surat(): void
    {
        $this->actingAs($this->mhsUser);
        $this->post(route('surat.store'), [
            'jenis' => 'aktif_kuliah', 'keperluan' => 'Beasiswa',
        ])->assertRedirect();

        $this->assertDatabaseHas('surat', ['mahasiswa_id' => $this->mahasiswa->id, 'status' => 'diajukan']);
    }

    public function test_staf_processing_surat_notifies_mahasiswa(): void
    {
        $surat = Surat::create(['mahasiswa_id' => $this->mahasiswa->id, 'jenis' => 'aktif_kuliah', 'keperluan' => 'x', 'status' => 'diajukan']);

        $this->actingAsRole('staf');
        $this->post(route('surat.proses', $surat), ['status' => 'selesai', 'catatan' => 'Selesai'])
            ->assertRedirect();

        $this->assertSame('selesai', $surat->fresh()->status);
        $this->assertDatabaseHas('app_notifications', ['user_id' => $this->mhsUser->id, 'title' => 'Status Surat Diperbarui']);
    }

    public function test_notification_mark_read(): void
    {
        $notif = AppNotification::create(['user_id' => $this->mhsUser->id, 'title' => 'Tes', 'message' => 'm']);

        $this->actingAs($this->mhsUser);
        $this->put(route('notifikasi.read', $notif))->assertRedirect();
        $this->assertNotNull($notif->fresh()->read_at);
    }

    public function test_mahasiswa_can_submit_edom(): void
    {
        $dosen = Dosen::create(['nidn' => '001', 'nama' => 'D', 'prodi_id' => $this->prodi->id]);
        $mk = MataKuliah::create(['kode' => 'TIF101', 'nama' => 'Algo', 'sks' => 3, 'semester' => 1, 'prodi_id' => $this->prodi->id, 'jenis' => 'wajib']);
        $ruang = Ruang::create(['nama' => 'R101', 'kapasitas' => 40]);
        $jadwal = Jadwal::create(['mata_kuliah_id' => $mk->id, 'dosen_id' => $dosen->id, 'ruang_id' => $ruang->id, 'kelas' => 'A', 'hari' => 1, 'jam_mulai' => '08:00', 'jam_selesai' => '09:40', 'semester' => 'ganjil', 'tahun' => 2026, 'kuota' => 40]);
        $krs = $this->mahasiswa->krs()->create(['semester' => 'ganjil', 'tahun' => 2026, 'status' => 'disetujui']);
        $krs->detail()->create(['jadwal_id' => $jadwal->id, 'status' => 'diambil']);

        $this->actingAs($this->mhsUser);
        $this->post(route('edom.store', $jadwal), [
            'jawaban' => [
                'penguasaan_materi' => 5, 'kejelasan' => 4, 'kedisiplinan' => 5,
                'interaksi' => 4, 'penilaian_adil' => 5,
            ],
            'komentar' => 'Bagus',
        ])->assertRedirect();

        $this->assertDatabaseHas('edom', ['mahasiswa_id' => $this->mahasiswa->id, 'jadwal_id' => $jadwal->id]);
    }

    public function test_edom_blocked_for_non_enrolled(): void
    {
        $dosen = Dosen::create(['nidn' => '001', 'nama' => 'D', 'prodi_id' => $this->prodi->id]);
        $mk = MataKuliah::create(['kode' => 'TIF101', 'nama' => 'Algo', 'sks' => 3, 'semester' => 1, 'prodi_id' => $this->prodi->id, 'jenis' => 'wajib']);
        $ruang = Ruang::create(['nama' => 'R101', 'kapasitas' => 40]);
        $jadwal = Jadwal::create(['mata_kuliah_id' => $mk->id, 'dosen_id' => $dosen->id, 'ruang_id' => $ruang->id, 'kelas' => 'A', 'hari' => 1, 'jam_mulai' => '08:00', 'jam_selesai' => '09:40', 'semester' => 'ganjil', 'tahun' => 2026, 'kuota' => 40]);

        $this->actingAs($this->mhsUser);
        $this->post(route('edom.store', $jadwal), [
            'jawaban' => ['penguasaan_materi' => 5, 'kejelasan' => 4, 'kedisiplinan' => 5, 'interaksi' => 4, 'penilaian_adil' => 5],
        ])->assertForbidden();
    }
}
