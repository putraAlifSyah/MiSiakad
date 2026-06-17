<?php

namespace Tests\Feature\Presensi;

use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Jadwal;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Pertemuan;
use App\Models\Prodi;
use App\Models\Role;
use App\Models\Ruang;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PresensiTest extends TestCase
{
    use RefreshDatabase;

    private Dosen $dosen;
    private User $dosenUser;
    private Mahasiswa $mahasiswa;
    private User $mhsUser;
    private Jadwal $jadwal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);

        $fakultas = Fakultas::create(['nama' => 'Teknik', 'kode' => 'FT']);
        $prodi = Prodi::create(['nama' => 'Informatika', 'kode' => 'TIF', 'fakultas_id' => $fakultas->id, 'jenjang' => 'S1']);
        $mk = MataKuliah::create(['kode' => 'TIF101', 'nama' => 'Algoritma', 'sks' => 3, 'semester' => 1, 'prodi_id' => $prodi->id, 'jenis' => 'wajib']);
        $ruang = Ruang::create(['nama' => 'R101', 'kapasitas' => 40]);

        $this->dosenUser = User::factory()->create(['role_id' => Role::where('slug', 'dosen')->value('id')]);
        $this->dosen = Dosen::create(['user_id' => $this->dosenUser->id, 'nidn' => '0011', 'nama' => 'Dr. Wali', 'prodi_id' => $prodi->id]);

        $this->jadwal = Jadwal::create([
            'mata_kuliah_id' => $mk->id, 'dosen_id' => $this->dosen->id, 'ruang_id' => $ruang->id,
            'kelas' => 'A', 'hari' => 1, 'jam_mulai' => '08:00', 'jam_selesai' => '09:40',
            'semester' => 'ganjil', 'tahun' => 2026, 'kuota' => 40,
        ]);

        $this->mhsUser = User::factory()->create(['role_id' => Role::where('slug', 'mahasiswa')->value('id')]);
        $this->mahasiswa = Mahasiswa::create([
            'user_id' => $this->mhsUser->id, 'nim' => '2026010001', 'nama' => 'Andi',
            'angkatan' => 2026, 'prodi_id' => $prodi->id, 'dosen_wali_id' => $this->dosen->id, 'status' => 'aktif',
        ]);

        // Mahasiswa enrolled via KRS disetujui
        $krs = $this->mahasiswa->krs()->create(['semester' => 'ganjil', 'tahun' => 2026, 'status' => 'disetujui']);
        $krs->detail()->create(['jadwal_id' => $this->jadwal->id, 'status' => 'diambil']);
    }

    public function test_dosen_can_create_pertemuan_with_qr(): void
    {
        $this->actingAs($this->dosenUser);

        $this->post(route('dosen.presensi.pertemuan.store', $this->jadwal), [
            'pertemuan_ke' => 1, 'tanggal' => '2026-09-01', 'materi' => 'Intro',
        ])->assertRedirect();

        $pertemuan = Pertemuan::first();
        $this->assertNotNull($pertemuan->qr_token);
        $this->assertTrue($pertemuan->qr_expired_at->isFuture());
    }

    public function test_dosen_can_save_presensi(): void
    {
        $this->actingAs($this->dosenUser);
        $pertemuan = $this->jadwal->pertemuan()->create(['pertemuan_ke' => 1, 'tanggal' => '2026-09-01', 'qr_token' => 'tok', 'qr_expired_at' => now()->addHour()]);

        $this->post(route('dosen.presensi.pertemuan.save', $pertemuan), [
            'presensi' => [
                ['mahasiswa_id' => $this->mahasiswa->id, 'status' => 'hadir'],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('presensi', [
            'pertemuan_id' => $pertemuan->id,
            'mahasiswa_id' => $this->mahasiswa->id,
            'status' => 'hadir',
        ]);
    }

    public function test_dosen_cannot_manage_other_dosen_jadwal(): void
    {
        $otherUser = User::factory()->create(['role_id' => Role::where('slug', 'dosen')->value('id')]);
        Dosen::create(['user_id' => $otherUser->id, 'nidn' => '0099', 'nama' => 'Lain', 'prodi_id' => $this->jadwal->mataKuliah->prodi_id]);

        $this->actingAs($otherUser);
        $this->get(route('dosen.presensi.jadwal', $this->jadwal))->assertForbidden();
    }

    public function test_mahasiswa_self_attend_via_valid_qr(): void
    {
        $pertemuan = $this->jadwal->pertemuan()->create(['pertemuan_ke' => 1, 'tanggal' => '2026-09-01', 'qr_token' => 'validtoken', 'qr_expired_at' => now()->addHour()]);

        $this->actingAs($this->mhsUser);
        $this->post(route('presensi.scan.submit', 'validtoken'))
            ->assertRedirect(route('krs.index'));

        $this->assertDatabaseHas('presensi', [
            'pertemuan_id' => $pertemuan->id,
            'mahasiswa_id' => $this->mahasiswa->id,
            'status' => 'hadir',
        ]);
    }

    public function test_expired_qr_rejected(): void
    {
        $this->jadwal->pertemuan()->create(['pertemuan_ke' => 1, 'tanggal' => '2026-09-01', 'qr_token' => 'expired', 'qr_expired_at' => now()->subHour()]);

        $this->actingAs($this->mhsUser);
        $this->post(route('presensi.scan.submit', 'expired'))->assertSessionHas('error');

        $this->assertDatabaseCount('presensi', 0);
    }

    public function test_non_enrolled_mahasiswa_cannot_attend(): void
    {
        $pertemuan = $this->jadwal->pertemuan()->create(['pertemuan_ke' => 1, 'tanggal' => '2026-09-01', 'qr_token' => 'tok2', 'qr_expired_at' => now()->addHour()]);

        $otherUser = User::factory()->create(['role_id' => Role::where('slug', 'mahasiswa')->value('id')]);
        Mahasiswa::create(['user_id' => $otherUser->id, 'nim' => '2026010099', 'nama' => 'Lain', 'angkatan' => 2026, 'prodi_id' => $this->jadwal->mataKuliah->prodi_id, 'status' => 'aktif']);

        $this->actingAs($otherUser);
        $this->post(route('presensi.scan.submit', 'tok2'))->assertSessionHas('error');

        $this->assertDatabaseCount('presensi', 0);
    }

    public function test_attendance_recap_below_threshold_flagged(): void
    {
        // 2 pertemuan, hadir 1 → 50% < 75%
        $p1 = $this->jadwal->pertemuan()->create(['pertemuan_ke' => 1, 'tanggal' => '2026-09-01', 'qr_token' => 't1', 'qr_expired_at' => now()->addHour()]);
        $this->jadwal->pertemuan()->create(['pertemuan_ke' => 2, 'tanggal' => '2026-09-08', 'qr_token' => 't2', 'qr_expired_at' => now()->addHour()]);
        $p1->presensi()->create(['mahasiswa_id' => $this->mahasiswa->id, 'status' => 'hadir']);

        $this->actingAs($this->dosenUser);
        $this->get(route('dosen.presensi.jadwal', $this->jadwal))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dosen/Presensi/Jadwal')
                ->where('rekap.0.persen', 50)
                ->where('rekap.0.memenuhi', false));
    }
}
