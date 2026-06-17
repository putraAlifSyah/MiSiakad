<?php

namespace Tests\Feature\Nilai;

use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Jadwal;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Nilai;
use App\Models\Prodi;
use App\Models\Role;
use App\Models\Ruang;
use App\Models\User;
use App\Services\IpCalculator;
use App\Services\NilaiCalculator;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NilaiTest extends TestCase
{
    use RefreshDatabase;

    private Prodi $prodi;
    private Dosen $dosen;
    private User $dosenUser;
    private Mahasiswa $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);

        $fakultas = Fakultas::create(['nama' => 'Teknik', 'kode' => 'FT']);
        $this->prodi = Prodi::create(['nama' => 'Informatika', 'kode' => 'TIF', 'fakultas_id' => $fakultas->id, 'jenjang' => 'S1']);
        $this->dosenUser = User::factory()->create(['role_id' => Role::where('slug', 'dosen')->value('id')]);
        $this->dosen = Dosen::create(['user_id' => $this->dosenUser->id, 'nidn' => '0011', 'nama' => 'Dr. Wali', 'prodi_id' => $this->prodi->id]);

        $mhsUser = User::factory()->create(['role_id' => Role::where('slug', 'mahasiswa')->value('id')]);
        $this->mahasiswa = Mahasiswa::create(['user_id' => $mhsUser->id, 'nim' => '2026010001', 'nama' => 'Andi', 'angkatan' => 2026, 'prodi_id' => $this->prodi->id, 'dosen_wali_id' => $this->dosen->id, 'status' => 'aktif']);
    }

    private function makeJadwal(int $sks = 3): Jadwal
    {
        $mk = MataKuliah::create(['kode' => 'TIF'.fake()->unique()->numberBetween(100, 999), 'nama' => 'MK', 'sks' => $sks, 'semester' => 1, 'prodi_id' => $this->prodi->id, 'jenis' => 'wajib']);
        $ruang = Ruang::create(['nama' => 'R'.fake()->unique()->numberBetween(1, 999), 'kapasitas' => 40]);
        $jadwal = Jadwal::create(['mata_kuliah_id' => $mk->id, 'dosen_id' => $this->dosen->id, 'ruang_id' => $ruang->id, 'kelas' => 'A', 'hari' => 1, 'jam_mulai' => '08:00', 'jam_selesai' => '09:40', 'semester' => 'ganjil', 'tahun' => 2026, 'kuota' => 40]);

        // Enroll mahasiswa
        $krs = $this->mahasiswa->krs()->firstOrCreate(['semester' => 'ganjil', 'tahun' => 2026], ['status' => 'disetujui']);
        $krs->detail()->create(['jadwal_id' => $jadwal->id, 'status' => 'diambil']);

        return $jadwal;
    }

    public function test_calculator_grade_conversion(): void
    {
        $this->assertSame('A', NilaiCalculator::huruf(85));
        $this->assertSame('B', NilaiCalculator::huruf(72));
        $this->assertSame('C', NilaiCalculator::huruf(60));
        $this->assertSame('E', NilaiCalculator::huruf(30));
        $this->assertSame(4.0, NilaiCalculator::mutu('A'));

        // Tugas 30 (80), UTS 30 (70), UAS 40 (90) => 80*0.3+70*0.3+90*0.4 = 81 => A
        $eval = NilaiCalculator::evaluate([
            ['bobot' => 30, 'nilai_angka' => 80],
            ['bobot' => 30, 'nilai_angka' => 70],
            ['bobot' => 40, 'nilai_angka' => 90],
        ]);
        $this->assertSame(81.0, $eval['nilai_akhir']);
        $this->assertSame('A', $eval['huruf']);
    }

    public function test_setup_komponen_requires_bobot_100(): void
    {
        $this->actingAs($this->dosenUser);
        $jadwal = $this->makeJadwal();

        $this->post(route('dosen.nilai.komponen', $jadwal), [
            'komponen' => [
                ['komponen' => 'UTS', 'bobot' => 50],
                ['komponen' => 'UAS', 'bobot' => 40],
            ],
        ])->assertSessionHasErrors('komponen');

        $this->assertDatabaseCount('nilai', 0);
    }

    public function test_full_grade_flow_and_lock(): void
    {
        $this->actingAs($this->dosenUser);
        $jadwal = $this->makeJadwal();

        // Setup komponen
        $this->post(route('dosen.nilai.komponen', $jadwal), [
            'komponen' => [
                ['komponen' => 'Tugas', 'bobot' => 30],
                ['komponen' => 'UTS', 'bobot' => 30],
                ['komponen' => 'UAS', 'bobot' => 40],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('nilai', ['mahasiswa_id' => $this->mahasiswa->id, 'jadwal_id' => $jadwal->id]);
        $this->assertDatabaseCount('nilai_komponen', 3);

        // Input nilai
        $this->post(route('dosen.nilai.save', $jadwal), [
            'rows' => [
                ['mahasiswa_id' => $this->mahasiswa->id, 'scores' => ['Tugas' => 80, 'UTS' => 70, 'UAS' => 90]],
            ],
        ])->assertSessionHasNoErrors();

        $nilai = Nilai::where('mahasiswa_id', $this->mahasiswa->id)->first();
        $this->assertSame('81.00', $nilai->nilai_akhir);
        $this->assertSame('A', $nilai->nilai_huruf);

        // Lock
        $this->post(route('dosen.nilai.lock', $jadwal))->assertSessionHasNoErrors();
        $this->assertTrue($nilai->fresh()->locked);

        // Tidak bisa save setelah lock
        $this->post(route('dosen.nilai.save', $jadwal), [
            'rows' => [['mahasiswa_id' => $this->mahasiswa->id, 'scores' => ['Tugas' => 10, 'UTS' => 10, 'UAS' => 10]]],
        ])->assertForbidden();
    }

    public function test_ips_and_ipk_calculation(): void
    {
        // Dua MK: 3 SKS nilai A (4.0), 2 SKS nilai B (3.0)
        // IPK = (3*4 + 2*3)/5 = 18/5 = 3.6
        $jadwalA = $this->makeJadwal(sks: 3);
        $jadwalB = $this->makeJadwal(sks: 2);

        Nilai::create(['mahasiswa_id' => $this->mahasiswa->id, 'jadwal_id' => $jadwalA->id, 'semester' => 'ganjil', 'tahun' => 2026, 'nilai_akhir' => 85, 'nilai_huruf' => 'A', 'bobot' => 4.0]);
        Nilai::create(['mahasiswa_id' => $this->mahasiswa->id, 'jadwal_id' => $jadwalB->id, 'semester' => 'ganjil', 'tahun' => 2026, 'nilai_akhir' => 72, 'nilai_huruf' => 'B', 'bobot' => 3.0]);

        $this->assertSame(3.6, IpCalculator::ipk($this->mahasiswa->fresh()));
        $this->assertSame(3.6, IpCalculator::ips($this->mahasiswa->fresh(), 'ganjil', 2026));
        $this->assertSame(5, IpCalculator::totalSksLulus($this->mahasiswa->fresh()));
    }

    public function test_mahasiswa_can_view_nilai_and_print_transkrip(): void
    {
        $jadwal = $this->makeJadwal(sks: 3);
        Nilai::create(['mahasiswa_id' => $this->mahasiswa->id, 'jadwal_id' => $jadwal->id, 'semester' => 'ganjil', 'tahun' => 2026, 'nilai_akhir' => 85, 'nilai_huruf' => 'A', 'bobot' => 4.0]);

        $this->actingAs($this->mahasiswa->user);

        $this->get(route('nilai.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Mahasiswa/Nilai/Index')
                ->where('ipk', 4)
                ->where('totalSks', 3));

        $this->get(route('nilai.transkrip'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get(route('nilai.khs', ['ganjil', 2026]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_dosen_cannot_grade_other_class(): void
    {
        $otherUser = User::factory()->create(['role_id' => Role::where('slug', 'dosen')->value('id')]);
        $otherDosen = Dosen::create(['user_id' => $otherUser->id, 'nidn' => '0099', 'nama' => 'Lain', 'prodi_id' => $this->prodi->id]);
        $jadwal = $this->makeJadwal();

        $this->actingAs($otherUser);
        $this->get(route('dosen.nilai.jadwal', $jadwal))->assertForbidden();
    }
}
