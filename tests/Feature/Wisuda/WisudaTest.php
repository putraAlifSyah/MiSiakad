<?php

namespace Tests\Feature\Wisuda;

use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Jadwal;
use App\Models\Kelulusan;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Nilai;
use App\Models\PendaftaranWisuda;
use App\Models\Prodi;
use App\Models\Role;
use App\Models\Ruang;
use App\Models\Tagihan;
use App\Models\User;
use App\Models\Wisuda;
use App\Services\KelulusanService;
use App\Services\PredikatCalculator;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WisudaTest extends TestCase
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
        $this->mahasiswa = Mahasiswa::create(['user_id' => $this->mhsUser->id, 'nim' => '2022010001', 'nama' => 'Andi', 'angkatan' => 2022, 'prodi_id' => $this->prodi->id, 'status' => 'aktif']);
    }

    private function actingAsRole(string $slug): User
    {
        $user = User::factory()->create(['role_id' => Role::where('slug', $slug)->value('id')]);
        $this->actingAs($user);

        return $user;
    }

    /** Beri mahasiswa nilai cukup untuk lulus (144 SKS, IPK tinggi). */
    private function makeLulusEligible(): void
    {
        $dosen = Dosen::create(['nidn' => '001', 'nama' => 'D', 'prodi_id' => $this->prodi->id]);
        // 48 MK x 3 SKS = 144 SKS, semua A
        for ($i = 0; $i < 48; $i++) {
            $mk = MataKuliah::create(['kode' => 'MK'.$i, 'nama' => 'MK', 'sks' => 3, 'semester' => 1, 'prodi_id' => $this->prodi->id, 'jenis' => 'wajib']);
            $ruang = Ruang::create(['nama' => 'R'.$i, 'kapasitas' => 40]);
            $jadwal = Jadwal::create(['mata_kuliah_id' => $mk->id, 'dosen_id' => $dosen->id, 'ruang_id' => $ruang->id, 'kelas' => 'A', 'hari' => 1, 'jam_mulai' => '08:00', 'jam_selesai' => '09:40', 'semester' => 'ganjil', 'tahun' => 2022, 'kuota' => 40]);
            Nilai::create(['mahasiswa_id' => $this->mahasiswa->id, 'jadwal_id' => $jadwal->id, 'semester' => 'ganjil', 'tahun' => 2022, 'nilai_akhir' => 85, 'nilai_huruf' => 'A', 'bobot' => 4.0]);
        }
    }

    public function test_predikat_calculation(): void
    {
        $this->assertSame('Cum Laude', PredikatCalculator::predikat(3.8));
        $this->assertSame('Sangat Memuaskan', PredikatCalculator::predikat(3.2));
        $this->assertSame('Memuaskan', PredikatCalculator::predikat(2.8));
    }

    public function test_syarat_not_eligible_when_sks_insufficient(): void
    {
        $syarat = KelulusanService::syarat($this->mahasiswa);
        $this->assertFalse($syarat['eligible']);
        $this->assertFalse($syarat['sks_ok']);
    }

    public function test_syarat_eligible_when_requirements_met(): void
    {
        $this->makeLulusEligible();
        $syarat = KelulusanService::syarat($this->mahasiswa->fresh());

        $this->assertTrue($syarat['sks_ok']);
        $this->assertTrue($syarat['ipk_ok']);
        $this->assertTrue($syarat['bebas_keuangan']);
        $this->assertTrue($syarat['eligible']);
    }

    public function test_tunggakan_blocks_eligibility(): void
    {
        $this->makeLulusEligible();
        Tagihan::create(['mahasiswa_id' => $this->mahasiswa->id, 'semester' => 'ganjil', 'tahun' => 2022, 'jenis' => 'spp', 'jumlah' => 1000000, 'status' => 'belum_bayar', 'due_date' => '2026-01-01']);

        $this->assertFalse(KelulusanService::isEligible($this->mahasiswa->fresh()));
    }

    public function test_staf_can_create_wisuda_period(): void
    {
        $this->actingAsRole('staf');
        $this->post(route('wisuda.store'), [
            'periode' => 'Wisuda I 2026', 'tanggal' => '2026-11-01', 'kuota' => 100, 'biaya' => 500000,
        ])->assertRedirect();

        $this->assertDatabaseHas('wisuda', ['periode' => 'Wisuda I 2026']);
    }

    public function test_mahasiswa_can_register_when_eligible(): void
    {
        Storage::fake('public');
        $this->makeLulusEligible();
        $wisuda = Wisuda::create(['periode' => 'Wisuda I', 'tanggal' => '2026-11-01', 'kuota' => 100, 'biaya' => 500000]);

        $this->actingAs($this->mhsUser);
        $this->post(route('mhs.wisuda.daftar', $wisuda), [
            'dokumen' => [UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf')],
        ])->assertRedirect();

        $this->assertDatabaseHas('pendaftaran_wisuda', ['mahasiswa_id' => $this->mahasiswa->id, 'wisuda_id' => $wisuda->id, 'status' => 'diajukan']);
    }

    public function test_ineligible_mahasiswa_cannot_register(): void
    {
        Storage::fake('public');
        $wisuda = Wisuda::create(['periode' => 'Wisuda I', 'tanggal' => '2026-11-01', 'kuota' => 100, 'biaya' => 500000]);

        $this->actingAs($this->mhsUser);
        $this->post(route('mhs.wisuda.daftar', $wisuda), [
            'dokumen' => [UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf')],
        ])->assertSessionHas('error');

        $this->assertDatabaseCount('pendaftaran_wisuda', 0);
    }

    public function test_verification_creates_kelulusan_and_ijazah(): void
    {
        $this->makeLulusEligible();
        $wisuda = Wisuda::create(['periode' => 'Wisuda I', 'tanggal' => '2026-11-01', 'kuota' => 100, 'biaya' => 500000]);
        $pendaftaran = PendaftaranWisuda::create(['mahasiswa_id' => $this->mahasiswa->id, 'wisuda_id' => $wisuda->id, 'status' => 'diajukan', 'dokumen' => []]);

        $this->actingAsRole('staf');
        $this->put(route('wisuda.verifikasi', $pendaftaran))->assertRedirect();

        $kelulusan = Kelulusan::where('mahasiswa_id', $this->mahasiswa->id)->first();
        $this->assertNotNull($kelulusan);
        $this->assertSame('Cum Laude', $kelulusan->predikat);
        $this->assertSame(144, $kelulusan->total_sks);
        $this->assertSame('diverifikasi', $pendaftaran->fresh()->status);
        $this->assertSame('lulus', $this->mahasiswa->fresh()->status);

        // Mahasiswa unduh ijazah
        $this->actingAs($this->mhsUser);
        $this->get(route('mhs.wisuda.ijazah'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_public_ijazah_verification(): void
    {
        $kelulusan = Kelulusan::create([
            'mahasiswa_id' => $this->mahasiswa->id, 'tanggal_lulus' => '2026-11-01',
            'ipk_akhir' => 3.8, 'total_sks' => 144, 'predikat' => 'Cum Laude', 'no_ijazah' => '2026/IJZ/TIF/2022010001',
        ]);

        // Tanpa login
        $this->get(route('verifikasi.ijazah', $kelulusan->no_ijazah))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Verifikasi/Ijazah')
                ->where('valid', true)
                ->where('data.nama', 'Andi'));

        $this->get(route('verifikasi.ijazah', 'NOMOR-PALSU'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('valid', false));
    }
}
