<?php

namespace Tests\Feature\Akademik;

use App\Models\Fakultas;
use App\Models\Kurikulum;
use App\Models\MataKuliah;
use App\Models\Prodi;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AkademikKurikulumTest extends TestCase
{
    use RefreshDatabase;

    private Prodi $prodi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);

        $fakultas = Fakultas::create(['nama' => 'Teknik', 'kode' => 'FT']);
        $this->prodi = Prodi::create([
            'nama' => 'Informatika', 'kode' => 'TIF',
            'fakultas_id' => $fakultas->id, 'jenjang' => 'S1',
        ]);
    }

    private function actingAsRole(string $slug): User
    {
        $user = User::factory()->create([
            'role_id' => Role::where('slug', $slug)->value('id'),
        ]);
        $this->actingAs($user);

        return $user;
    }

    private function mk(string $kode): MataKuliah
    {
        return MataKuliah::create([
            'kode' => $kode, 'nama' => "MK {$kode}", 'sks' => 3,
            'semester' => 1, 'prodi_id' => $this->prodi->id, 'jenis' => 'wajib',
        ]);
    }

    public function test_staf_can_create_mata_kuliah(): void
    {
        $this->actingAsRole('staf');

        $this->post(route('akademik.mata-kuliah.store'), [
            'kode' => 'TIF101', 'nama' => 'Algoritma', 'sks' => 3,
            'semester' => 1, 'prodi_id' => $this->prodi->id, 'jenis' => 'wajib',
        ])->assertRedirect(route('akademik.mata-kuliah.index'));

        $this->assertDatabaseHas('mata_kuliah', ['kode' => 'TIF101']);
    }

    public function test_prasyarat_is_synced_on_update(): void
    {
        $this->actingAsRole('admin');
        $algo = $this->mk('TIF101');
        $struktur = $this->mk('TIF201');

        $this->put(route('akademik.mata-kuliah.update', $struktur), [
            'kode' => $struktur->kode, 'nama' => $struktur->nama, 'sks' => 3,
            'semester' => 2, 'prodi_id' => $this->prodi->id, 'jenis' => 'wajib',
            'prasyarat' => [$algo->id],
        ])->assertRedirect();

        $this->assertTrue($struktur->prasyarat()->where('mata_kuliah.id', $algo->id)->exists());
    }

    public function test_mk_cannot_be_its_own_prasyarat(): void
    {
        $this->actingAsRole('admin');
        $mk = $this->mk('TIF101');

        $this->put(route('akademik.mata-kuliah.update', $mk), [
            'kode' => $mk->kode, 'nama' => $mk->nama, 'sks' => 3,
            'semester' => 1, 'prodi_id' => $this->prodi->id, 'jenis' => 'wajib',
            'prasyarat' => [$mk->id],
        ])->assertRedirect();

        $this->assertCount(0, $mk->prasyarat()->get());
    }

    public function test_kurikulum_crud_and_attach_mk(): void
    {
        $this->actingAsRole('admin');
        $mk = $this->mk('TIF101');

        $this->post(route('akademik.kurikulum.store'), [
            'nama' => 'Kurikulum 2026', 'prodi_id' => $this->prodi->id,
            'tahun_berlaku' => 2026, 'aktif' => true,
        ])->assertRedirect();

        $kurikulum = Kurikulum::first();
        $this->assertNotNull($kurikulum);

        $this->post(route('akademik.kurikulum.mk.attach', $kurikulum), [
            'mata_kuliah_id' => $mk->id, 'semester' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('kurikulum_mk', [
            'kurikulum_id' => $kurikulum->id,
            'mata_kuliah_id' => $mk->id,
            'semester' => 1,
        ]);

        $this->delete(route('akademik.kurikulum.mk.detach', [$kurikulum, $mk]))
            ->assertRedirect();
        $this->assertDatabaseMissing('kurikulum_mk', [
            'kurikulum_id' => $kurikulum->id, 'mata_kuliah_id' => $mk->id,
        ]);
    }

    public function test_mahasiswa_role_forbidden(): void
    {
        $this->actingAsRole('mahasiswa');

        $this->get(route('akademik.mata-kuliah.index'))->assertForbidden();
        $this->get(route('akademik.kurikulum.index'))->assertForbidden();
    }
}
