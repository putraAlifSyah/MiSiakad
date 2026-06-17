<?php

namespace Tests\Feature\Laporan;

use App\Models\Fakultas;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanDashboardTest extends TestCase
{
    use RefreshDatabase;

    private Prodi $prodi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);

        $fakultas = Fakultas::create(['nama' => 'Teknik', 'kode' => 'FT']);
        $this->prodi = Prodi::create(['nama' => 'Informatika', 'kode' => 'TIF', 'fakultas_id' => $fakultas->id, 'jenjang' => 'S1']);
    }

    private function userWithRole(string $slug): User
    {
        return User::factory()->create(['role_id' => Role::where('slug', $slug)->value('id')]);
    }

    public function test_admin_dashboard_shows_counts(): void
    {
        $u = $this->userWithRole('mahasiswa');
        Mahasiswa::create(['user_id' => $u->id, 'nim' => '2026010001', 'nama' => 'Andi', 'angkatan' => 2026, 'prodi_id' => $this->prodi->id, 'status' => 'aktif']);

        $admin = $this->userWithRole('admin');
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->where('role', 'admin')
                ->where('stats.mahasiswa_aktif', 1));
    }

    public function test_mahasiswa_dashboard_shows_personal_stats(): void
    {
        $u = $this->userWithRole('mahasiswa');
        Mahasiswa::create(['user_id' => $u->id, 'nim' => '2026010001', 'nama' => 'Andi', 'angkatan' => 2026, 'prodi_id' => $this->prodi->id, 'status' => 'aktif']);

        $this->actingAs($u)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('role', 'mahasiswa')
                ->has('stats.ipk'));
    }

    public function test_pimpinan_can_view_laporan(): void
    {
        $this->actingAs($this->userWithRole('pimpinan'))
            ->get(route('laporan.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Laporan/Index')
                ->has('distribusiNilai', 7)
                ->has('perProdi'));
    }

    public function test_mahasiswa_cannot_view_laporan(): void
    {
        $this->actingAs($this->userWithRole('mahasiswa'))
            ->get(route('laporan.index'))
            ->assertForbidden();
    }

    public function test_pddikti_export(): void
    {
        $u = $this->userWithRole('mahasiswa');
        Mahasiswa::create(['user_id' => $u->id, 'nim' => '2026010001', 'nama' => 'Andi', 'angkatan' => 2026, 'prodi_id' => $this->prodi->id, 'status' => 'aktif']);

        $res = $this->actingAs($this->userWithRole('staf'))
            ->get(route('laporan.pddikti'));

        $res->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('2026010001', $res->streamedContent());
    }
}
