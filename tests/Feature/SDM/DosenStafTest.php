<?php

namespace Tests\Feature\SDM;

use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Prodi;
use App\Models\Role;
use App\Models\Staf;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DosenStafTest extends TestCase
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

    public function test_admin_can_create_dosen_with_account(): void
    {
        $this->actingAsRole('admin');

        $this->post(route('sdm.dosen.store'), [
            'nama' => 'Dr. Budi',
            'email' => 'budi.dosen@sia.test',
            'nidn' => '0011223344',
            'prodi_id' => $this->prodi->id,
            'jabatan' => 'Lektor',
            'golongan' => 'III/c',
        ])->assertRedirect(route('sdm.dosen.index'));

        $this->assertDatabaseHas('dosen', ['nidn' => '0011223344', 'jabatan' => 'Lektor']);
        $this->assertDatabaseHas('users', [
            'email' => 'budi.dosen@sia.test',
            'role_id' => Role::where('slug', 'dosen')->value('id'),
        ]);
    }

    public function test_dosen_document_upload_and_delete(): void
    {
        Storage::fake('public');
        $this->actingAsRole('admin');

        $dosen = Dosen::create([
            'nidn' => '0011223344', 'nama' => 'Dr. Budi', 'prodi_id' => $this->prodi->id,
        ]);

        $this->post(route('sdm.dosen.dokumen.upload', $dosen), [
            'jenis' => 'SK',
            'file' => UploadedFile::fake()->create('sk.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $dosen->refresh();
        $this->assertCount(1, $dosen->dokumen);
        Storage::disk('public')->assertExists($dosen->dokumen[0]['path']);

        $docId = $dosen->dokumen[0]['id'];
        $this->delete(route('sdm.dosen.dokumen.delete', [$dosen->id, $docId]))
            ->assertRedirect();

        $this->assertCount(0, $dosen->refresh()->dokumen ?? []);
    }

    public function test_dosen_csv_export(): void
    {
        $this->actingAsRole('staf');
        Dosen::create(['nidn' => '0011223344', 'nama' => 'Dr. Budi', 'prodi_id' => $this->prodi->id]);

        $res = $this->get(route('sdm.dosen.export.csv'));
        $res->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('0011223344', $res->streamedContent());
    }

    public function test_admin_can_create_staf_with_account(): void
    {
        $this->actingAsRole('admin');

        $this->post(route('sdm.staf.store'), [
            'nama' => 'Siti',
            'email' => 'siti.staf@sia.test',
            'nip' => '198501012010',
            'unit' => 'BAAK',
            'jabatan' => 'Kepala BAAK',
        ])->assertRedirect();

        $this->assertDatabaseHas('staf', ['nip' => '198501012010']);
        $this->assertDatabaseHas('users', [
            'email' => 'siti.staf@sia.test',
            'role_id' => Role::where('slug', 'staf')->value('id'),
        ]);
    }

    public function test_dosen_role_cannot_manage_sdm(): void
    {
        $this->actingAsRole('dosen');

        $this->get(route('sdm.dosen.index'))->assertForbidden();
    }
}
