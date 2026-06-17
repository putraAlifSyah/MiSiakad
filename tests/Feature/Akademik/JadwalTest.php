<?php

namespace Tests\Feature\Akademik;

use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Jadwal;
use App\Models\MataKuliah;
use App\Models\Prodi;
use App\Models\Role;
use App\Models\Ruang;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JadwalTest extends TestCase
{
    use RefreshDatabase;

    private Prodi $prodi;
    private MataKuliah $mk;
    private Ruang $ruang;
    private Dosen $dosen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);

        $fakultas = Fakultas::create(['nama' => 'Teknik', 'kode' => 'FT']);
        $this->prodi = Prodi::create(['nama' => 'Informatika', 'kode' => 'TIF', 'fakultas_id' => $fakultas->id, 'jenjang' => 'S1']);
        $this->mk = MataKuliah::create(['kode' => 'TIF101', 'nama' => 'Algoritma', 'sks' => 3, 'semester' => 1, 'prodi_id' => $this->prodi->id, 'jenis' => 'wajib']);
        $this->ruang = Ruang::create(['nama' => 'R101', 'kapasitas' => 40]);
        $this->dosen = Dosen::create(['nidn' => '0011223344', 'nama' => 'Dr. Budi', 'prodi_id' => $this->prodi->id]);
    }

    private function actingAsRole(string $slug): User
    {
        $user = User::factory()->create(['role_id' => Role::where('slug', $slug)->value('id')]);
        $this->actingAs($user);

        return $user;
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'mata_kuliah_id' => $this->mk->id,
            'dosen_id' => $this->dosen->id,
            'ruang_id' => $this->ruang->id,
            'kelas' => 'A',
            'hari' => 1,
            'jam_mulai' => '08:00',
            'jam_selesai' => '09:40',
            'semester' => 'ganjil',
            'tahun' => 2026,
            'kuota' => 40,
        ], $override);
    }

    public function test_staf_can_create_jadwal(): void
    {
        $this->actingAsRole('staf');

        $this->post(route('akademik.jadwal.store'), $this->payload())
            ->assertRedirect(route('akademik.jadwal.index'));

        $this->assertDatabaseHas('jadwal', ['mata_kuliah_id' => $this->mk->id, 'hari' => 1]);
    }

    public function test_room_conflict_is_detected(): void
    {
        $this->actingAsRole('admin');
        $this->post(route('akademik.jadwal.store'), $this->payload());

        // Jadwal kedua: ruang sama, jam beririsan (09:00-10:00 vs 08:00-09:40)
        $this->post(route('akademik.jadwal.store'), $this->payload([
            'dosen_id' => null,
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
        ]))->assertSessionHasErrors('jam_mulai');

        $this->assertSame(1, Jadwal::count());
    }

    public function test_dosen_conflict_is_detected(): void
    {
        $this->actingAsRole('admin');
        $this->post(route('akademik.jadwal.store'), $this->payload());

        // Dosen sama, ruang beda, jam beririsan
        $ruang2 = Ruang::create(['nama' => 'R102', 'kapasitas' => 30]);
        $this->post(route('akademik.jadwal.store'), $this->payload([
            'ruang_id' => $ruang2->id,
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
        ]))->assertSessionHasErrors('jam_mulai');

        $this->assertSame(1, Jadwal::count());
    }

    public function test_no_conflict_when_time_not_overlapping(): void
    {
        $this->actingAsRole('admin');
        $this->post(route('akademik.jadwal.store'), $this->payload());

        // Jam tidak beririsan (10:00-11:40)
        $this->post(route('akademik.jadwal.store'), $this->payload([
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:40',
        ]))->assertSessionHasNoErrors();

        $this->assertSame(2, Jadwal::count());
    }

    public function test_no_conflict_when_different_day(): void
    {
        $this->actingAsRole('admin');
        $this->post(route('akademik.jadwal.store'), $this->payload());

        $this->post(route('akademik.jadwal.store'), $this->payload(['hari' => 2]))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Jadwal::count());
    }

    public function test_jadwal_ujian_room_conflict(): void
    {
        $this->actingAsRole('admin');

        $ujian = [
            'mata_kuliah_id' => $this->mk->id,
            'ruang_id' => $this->ruang->id,
            'tipe' => 'uts',
            'tanggal' => '2026-10-20',
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'semester' => 'ganjil',
            'tahun' => 2026,
        ];

        $this->post(route('akademik.jadwal-ujian.store'), $ujian)->assertSessionHasNoErrors();

        // Ruang & tanggal sama, jam beririsan
        $this->post(route('akademik.jadwal-ujian.store'), array_merge($ujian, [
            'jam_mulai' => '09:00', 'jam_selesai' => '11:00',
        ]))->assertSessionHasErrors('jam_mulai');
    }

    public function test_dosen_role_forbidden_from_jadwal(): void
    {
        $this->actingAsRole('dosen');

        $this->get(route('akademik.jadwal.index'))->assertForbidden();
    }
}
