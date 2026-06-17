<?php

namespace Tests\Feature\Krs;

use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Jadwal;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Prodi;
use App\Models\Role;
use App\Models\Ruang;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KrsFlowTest extends TestCase
{
    use RefreshDatabase;

    private Prodi $prodi;
    private Dosen $dosen;
    private User $dosenUser;
    private Mahasiswa $mahasiswa;
    private User $mhsUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);

        $fakultas = Fakultas::create(['nama' => 'Teknik', 'kode' => 'FT']);
        $this->prodi = Prodi::create(['nama' => 'Informatika', 'kode' => 'TIF', 'fakultas_id' => $fakultas->id, 'jenjang' => 'S1']);

        $this->dosenUser = User::factory()->create(['role_id' => Role::where('slug', 'dosen')->value('id')]);
        $this->dosen = Dosen::create(['user_id' => $this->dosenUser->id, 'nidn' => '0011', 'nama' => 'Dr. Wali', 'prodi_id' => $this->prodi->id]);

        $this->mhsUser = User::factory()->create(['role_id' => Role::where('slug', 'mahasiswa')->value('id')]);
        $this->mahasiswa = Mahasiswa::create([
            'user_id' => $this->mhsUser->id, 'nim' => '2026010001', 'nama' => 'Andi',
            'angkatan' => 2026, 'prodi_id' => $this->prodi->id, 'dosen_wali_id' => $this->dosen->id, 'status' => 'aktif',
        ]);
    }

    private function makeJadwal(int $sks = 3, int $kuota = 40, ?MataKuliah $mk = null): Jadwal
    {
        $mk ??= MataKuliah::create(['kode' => 'TIF'.fake()->unique()->numberBetween(100, 999), 'nama' => 'MK', 'sks' => $sks, 'semester' => 1, 'prodi_id' => $this->prodi->id, 'jenis' => 'wajib']);
        $ruang = Ruang::create(['nama' => 'R'.fake()->unique()->numberBetween(1, 999), 'kapasitas' => 40]);

        return Jadwal::create([
            'mata_kuliah_id' => $mk->id, 'dosen_id' => $this->dosen->id, 'ruang_id' => $ruang->id,
            'kelas' => 'A', 'hari' => 1, 'jam_mulai' => '08:00', 'jam_selesai' => '09:40',
            'semester' => 'ganjil', 'tahun' => 2026, 'kuota' => $kuota,
        ]);
    }

    private function makeKrs(): Krs
    {
        return $this->mahasiswa->krs()->create([
            'semester' => 'ganjil', 'tahun' => 2026, 'status' => 'draft', 'dosen_wali_id' => $this->dosen->id,
        ]);
    }

    public function test_mahasiswa_can_create_and_fill_krs(): void
    {
        $this->actingAs($this->mhsUser);
        $jadwal = $this->makeJadwal();

        $this->post(route('krs.store'), ['semester' => 'ganjil', 'tahun' => 2026])->assertRedirect();
        $krs = Krs::first();

        $this->post(route('krs.detail.add', $krs), ['jadwal_id' => $jadwal->id])->assertRedirect();
        $this->assertDatabaseHas('krs_detail', ['krs_id' => $krs->id, 'jadwal_id' => $jadwal->id]);
    }

    public function test_duplicate_krs_semester_rejected(): void
    {
        $this->actingAs($this->mhsUser);
        $this->makeKrs();

        $this->post(route('krs.store'), ['semester' => 'ganjil', 'tahun' => 2026])
            ->assertSessionHasErrors('semester');
    }

    public function test_sks_limit_enforced(): void
    {
        $this->actingAs($this->mhsUser);
        $krs = $this->makeKrs();

        // Tambah jadwal 24 SKS (batas), lalu 1 lagi harus ditolak
        $j1 = $this->makeJadwal(sks: 24);
        $this->post(route('krs.detail.add', $krs), ['jadwal_id' => $j1->id])->assertSessionHasNoErrors();

        $j2 = $this->makeJadwal(sks: 3);
        $this->post(route('krs.detail.add', $krs), ['jadwal_id' => $j2->id])
            ->assertSessionHasErrors('jadwal_id');

        $this->assertSame(1, $krs->detail()->count());
    }

    public function test_full_quota_rejected(): void
    {
        $this->actingAs($this->mhsUser);
        $krs = $this->makeKrs();
        $jadwal = $this->makeJadwal(kuota: 1);

        // Isi kuota dengan mahasiswa lain
        $otherMhs = Mahasiswa::create(['nim' => '2026010099', 'nama' => 'Lain', 'angkatan' => 2026, 'prodi_id' => $this->prodi->id, 'status' => 'aktif']);
        $otherKrs = $otherMhs->krs()->create(['semester' => 'ganjil', 'tahun' => 2026, 'status' => 'draft']);
        $otherKrs->detail()->create(['jadwal_id' => $jadwal->id, 'status' => 'diambil']);

        $this->post(route('krs.detail.add', $krs), ['jadwal_id' => $jadwal->id])
            ->assertSessionHasErrors('jadwal_id');
    }

    public function test_prasyarat_blocks_when_unmet(): void
    {
        $this->actingAs($this->mhsUser);
        $krs = $this->makeKrs();

        $dasar = MataKuliah::create(['kode' => 'TIF100', 'nama' => 'Dasar', 'sks' => 3, 'semester' => 1, 'prodi_id' => $this->prodi->id, 'jenis' => 'wajib']);
        $lanjut = MataKuliah::create(['kode' => 'TIF200', 'nama' => 'Lanjut', 'sks' => 3, 'semester' => 2, 'prodi_id' => $this->prodi->id, 'jenis' => 'wajib']);
        $lanjut->prasyarat()->attach($dasar->id);

        $jadwalLanjut = $this->makeJadwal(mk: $lanjut);

        $this->post(route('krs.detail.add', $krs), ['jadwal_id' => $jadwalLanjut->id])
            ->assertSessionHasErrors('jadwal_id');
    }

    public function test_submit_and_approve_flow(): void
    {
        // Mahasiswa isi & ajukan
        $this->actingAs($this->mhsUser);
        $krs = $this->makeKrs();
        $jadwal = $this->makeJadwal();
        $this->post(route('krs.detail.add', $krs), ['jadwal_id' => $jadwal->id]);
        $this->post(route('krs.submit', $krs))->assertRedirect(route('krs.index'));
        $this->assertSame('diajukan', $krs->fresh()->status);

        // Dosen wali setujui
        $this->actingAs($this->dosenUser);
        $this->put(route('dosen.krs.approve', $krs))->assertRedirect();
        $this->assertSame('disetujui', $krs->fresh()->status);

        // Cetak PDF setelah disetujui
        $this->actingAs($this->mhsUser);
        $this->get(route('krs.print', $krs))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_reject_returns_krs_to_editable(): void
    {
        $this->actingAs($this->mhsUser);
        $krs = $this->makeKrs();
        $jadwal = $this->makeJadwal();
        $this->post(route('krs.detail.add', $krs), ['jadwal_id' => $jadwal->id]);
        $this->post(route('krs.submit', $krs));

        $this->actingAs($this->dosenUser);
        $this->put(route('dosen.krs.reject', $krs), ['catatan' => 'Tambah MK wajib'])->assertRedirect();
        $this->assertSame('ditolak', $krs->fresh()->status);

        // Mahasiswa bisa edit lagi
        $this->actingAs($this->mhsUser);
        $jadwal2 = $this->makeJadwal();
        $this->post(route('krs.detail.add', $krs), ['jadwal_id' => $jadwal2->id])
            ->assertSessionHasNoErrors();
    }

    public function test_dosen_cannot_approve_non_advisee(): void
    {
        $otherDosenUser = User::factory()->create(['role_id' => Role::where('slug', 'dosen')->value('id')]);
        Dosen::create(['user_id' => $otherDosenUser->id, 'nidn' => '0099', 'nama' => 'Lain', 'prodi_id' => $this->prodi->id]);

        $krs = $this->makeKrs();
        $jadwal = $this->makeJadwal();
        $krs->detail()->create(['jadwal_id' => $jadwal->id, 'status' => 'diambil']);
        $krs->update(['status' => 'diajukan']);

        $this->actingAs($otherDosenUser);
        $this->put(route('dosen.krs.approve', $krs))->assertForbidden();
    }
}
