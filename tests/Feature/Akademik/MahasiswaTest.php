<?php

namespace Tests\Feature\Akademik;

use App\Models\Fakultas;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\Role;
use App\Models\User;
use App\Services\NimGenerator;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MahasiswaTest extends TestCase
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

    public function test_staf_can_view_mahasiswa_list(): void
    {
        $this->actingAsRole('staf');

        $this->get(route('akademik.mahasiswa.index'))->assertOk();
    }

    public function test_dosen_cannot_access_mahasiswa_management(): void
    {
        $this->actingAsRole('dosen');

        $this->get(route('akademik.mahasiswa.index'))->assertForbidden();
    }

    public function test_nim_is_generated_in_expected_format(): void
    {
        $nim = NimGenerator::generate(2026, $this->prodi->id);

        // 2026 + prodi_id(2 digit) + 0001
        $expected = '2026'.str_pad((string) $this->prodi->id, 2, '0', STR_PAD_LEFT).'0001';
        $this->assertSame($expected, $nim);
    }

    public function test_nim_increments_for_same_prodi_and_angkatan(): void
    {
        $this->actingAsRole('admin');

        foreach (['A', 'B'] as $name) {
            $this->post(route('akademik.mahasiswa.store'), [
                'nama' => "Mhs {$name}",
                'email' => strtolower($name).'@sia.test',
                'angkatan' => 2026,
                'prodi_id' => $this->prodi->id,
                'status' => 'aktif',
            ])->assertRedirect();
        }

        $nims = Mahasiswa::orderBy('nim')->pluck('nim');
        $this->assertSame((int) $nims[0] + 1, (int) $nims[1]);
    }

    public function test_admin_can_create_mahasiswa_with_user_account(): void
    {
        $this->actingAsRole('admin');

        $this->post(route('akademik.mahasiswa.store'), [
            'nama' => 'Andi',
            'email' => 'andi@sia.test',
            'angkatan' => 2026,
            'prodi_id' => $this->prodi->id,
            'status' => 'aktif',
        ])->assertRedirect(route('akademik.mahasiswa.index'));

        $this->assertDatabaseHas('mahasiswa', ['nama' => 'Andi']);
        $this->assertDatabaseHas('users', [
            'email' => 'andi@sia.test',
            'role_id' => Role::where('slug', 'mahasiswa')->value('id'),
        ]);
    }

    public function test_photo_upload_is_stored(): void
    {
        Storage::fake('public');
        $this->actingAsRole('admin');

        $this->post(route('akademik.mahasiswa.store'), [
            'nama' => 'Budi',
            'email' => 'budi@sia.test',
            'angkatan' => 2026,
            'prodi_id' => $this->prodi->id,
            'status' => 'aktif',
            'foto' => UploadedFile::fake()->image('foto.jpg'),
        ])->assertRedirect();

        $path = Mahasiswa::first()->foto_path;
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_csv_export_returns_download(): void
    {
        $this->actingAsRole('staf');
        Mahasiswa::create([
            'nim' => '2026010001', 'nama' => 'Andi', 'angkatan' => 2026,
            'prodi_id' => $this->prodi->id, 'status' => 'aktif',
        ]);

        $res = $this->get(route('akademik.mahasiswa.export.csv'));
        $res->assertOk();
        $res->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('2026010001', $res->streamedContent());
    }

    public function test_pdf_export_returns_pdf(): void
    {
        $this->actingAsRole('staf');
        Mahasiswa::create([
            'nim' => '2026010001', 'nama' => 'Andi', 'angkatan' => 2026,
            'prodi_id' => $this->prodi->id, 'status' => 'aktif',
        ]);

        $res = $this->get(route('akademik.mahasiswa.export.pdf'));
        $res->assertOk();
        $res->assertHeader('content-type', 'application/pdf');
    }

    public function test_search_filter_works(): void
    {
        $this->actingAsRole('staf');
        Mahasiswa::create(['nim' => '2026010001', 'nama' => 'Andi Wijaya', 'angkatan' => 2026, 'prodi_id' => $this->prodi->id, 'status' => 'aktif']);
        Mahasiswa::create(['nim' => '2026010002', 'nama' => 'Citra Dewi', 'angkatan' => 2025, 'prodi_id' => $this->prodi->id, 'status' => 'cuti']);

        $res = $this->get(route('akademik.mahasiswa.index', ['search' => 'Citra']));
        $res->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Akademik/Mahasiswa/Index')
                ->has('mahasiswa.data', 1)
                ->where('mahasiswa.data.0.nama', 'Citra Dewi'));
    }
}
