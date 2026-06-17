<?php

namespace Tests\Feature\Master;

use App\Models\Fakultas;
use App\Models\Prodi;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function actingAsRole(string $slug): User
    {
        $user = User::factory()->create([
            'role_id' => Role::where('slug', $slug)->value('id'),
        ]);
        $this->actingAs($user);

        return $user;
    }

    public function test_staf_can_create_fakultas_and_prodi(): void
    {
        $this->actingAsRole('staf');

        $this->post(route('master.fakultas.store'), ['nama' => 'Teknik', 'kode' => 'FT'])
            ->assertRedirect();
        $fakultas = Fakultas::firstWhere('kode', 'FT');
        $this->assertNotNull($fakultas);

        $this->post(route('master.prodi.store'), [
            'nama' => 'Informatika', 'kode' => 'TIF',
            'fakultas_id' => $fakultas->id, 'jenjang' => 'S1', 'akreditasi' => 'B',
        ])->assertRedirect();

        $this->assertDatabaseHas('prodi', ['kode' => 'TIF', 'fakultas_id' => $fakultas->id]);
    }

    public function test_fakultas_with_prodi_cannot_be_deleted(): void
    {
        $this->actingAsRole('admin');
        $fakultas = Fakultas::create(['nama' => 'Teknik', 'kode' => 'FT']);
        Prodi::create(['nama' => 'Informatika', 'kode' => 'TIF', 'fakultas_id' => $fakultas->id, 'jenjang' => 'S1']);

        $this->delete(route('master.fakultas.destroy', $fakultas))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('fakultas', ['id' => $fakultas->id]);
    }

    public function test_mahasiswa_role_is_forbidden(): void
    {
        $this->actingAsRole('mahasiswa');

        $this->get(route('master.fakultas.index'))->assertForbidden();
    }
}
