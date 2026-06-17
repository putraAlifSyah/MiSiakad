<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Jadwal;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Prodi;
use App\Models\Role;
use App\Models\Ruang;
use App\Models\Tagihan;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ValidationSecurityTest extends TestCase
{
    use RefreshDatabase;

    private Prodi $prodi;
    private User $admin;
    private User $staf;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
        $rid = fn ($s) => Role::where('slug', $s)->value('id');
        $this->admin = User::factory()->create(['role_id' => $rid('admin')]);
        $this->staf = User::factory()->create(['role_id' => $rid('staf')]);
        $f = Fakultas::create(['nama' => 'T', 'kode' => 'FT']);
        $this->prodi = Prodi::create(['nama' => 'Informatika', 'kode' => 'TIF', 'fakultas_id' => $f->id, 'jenjang' => 'S1']);
    }

    // ---------- VALIDASI ----------

    public function test_user_create_rejects_invalid_and_duplicate(): void
    {
        $this->actingAs($this->admin);
        $dosenRole = Role::where('slug', 'dosen')->value('id');

        // email invalid + password lemah + role tak ada
        $this->post(route('admin.users.store'), [
            'name' => '', 'email' => 'bukan-email', 'role_id' => 99999,
            'password' => '123', 'password_confirmation' => '999', 'is_active' => true,
        ])->assertSessionHasErrors(['name', 'email', 'role_id', 'password']);

        // duplikat email
        User::factory()->create(['email' => 'dup@sia.test']);
        $this->post(route('admin.users.store'), [
            'name' => 'X', 'email' => 'dup@sia.test', 'role_id' => $dosenRole,
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('email');
    }

    public function test_mata_kuliah_sks_and_jenis_bounds(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('akademik.mata-kuliah.store'), [
            'kode' => 'X1', 'nama' => 'Y', 'sks' => 0, 'semester' => 99,
            'prodi_id' => $this->prodi->id, 'jenis' => 'aneh',
        ])->assertSessionHasErrors(['sks', 'semester', 'jenis']);

        $this->post(route('akademik.mata-kuliah.store'), [
            'kode' => 'X1', 'nama' => 'Y', 'sks' => 99,
            'prodi_id' => $this->prodi->id, 'jenis' => 'wajib',
        ])->assertSessionHasErrors('sks');
    }

    public function test_jadwal_rejects_end_before_start_and_bad_time(): void
    {
        $this->actingAs($this->admin);
        $mk = MataKuliah::create(['kode' => 'TIF1', 'nama' => 'A', 'sks' => 3, 'semester' => 1, 'prodi_id' => $this->prodi->id, 'jenis' => 'wajib']);

        $this->post(route('akademik.jadwal.store'), [
            'mata_kuliah_id' => $mk->id, 'kelas' => 'A', 'hari' => 9,
            'jam_mulai' => '10:00', 'jam_selesai' => '09:00',
            'semester' => 'ganjil', 'tahun' => 2026, 'kuota' => 0,
        ])->assertSessionHasErrors(['hari', 'jam_selesai', 'kuota']);
    }

    public function test_tagihan_rejects_negative_amount(): void
    {
        $this->actingAs($this->staf);
        $this->post(route('keuangan.tagihan.generate'), [
            'semester' => 'ganjil', 'tahun' => 2026, 'jenis' => 'spp',
            'jumlah' => -5000, 'due_date' => '2026-09-01',
        ])->assertSessionHasErrors('jumlah');
    }

    public function test_pay_rejects_invalid_method(): void
    {
        $mhsUser = User::factory()->create(['role_id' => Role::where('slug', 'mahasiswa')->value('id')]);
        $mhs = Mahasiswa::create(['user_id' => $mhsUser->id, 'nim' => '2026010001', 'nama' => 'A', 'angkatan' => 2026, 'prodi_id' => $this->prodi->id, 'status' => 'aktif']);
        $tagihan = Tagihan::create(['mahasiswa_id' => $mhs->id, 'semester' => 'ganjil', 'tahun' => 2026, 'jenis' => 'spp', 'jumlah' => 1000, 'status' => 'belum_bayar', 'due_date' => '2026-09-01']);

        $this->actingAs($mhsUser)
            ->post(route('keuangan.pay', $tagihan), ['metode' => 'bitcoin'])
            ->assertSessionHasErrors('metode');
    }

    public function test_photo_upload_rejects_non_image_and_oversize(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin);

        // file bukan gambar
        $this->post(route('akademik.mahasiswa.store'), [
            'nama' => 'A', 'email' => 'a@sia.test', 'angkatan' => 2026,
            'prodi_id' => $this->prodi->id, 'status' => 'aktif',
            'foto' => UploadedFile::fake()->create('virus.exe', 100),
        ])->assertSessionHasErrors('foto');

        // gambar > 2MB
        $this->post(route('akademik.mahasiswa.store'), [
            'nama' => 'B', 'email' => 'b@sia.test', 'angkatan' => 2026,
            'prodi_id' => $this->prodi->id, 'status' => 'aktif',
            'foto' => UploadedFile::fake()->image('big.jpg')->size(3000),
        ])->assertSessionHasErrors('foto');
    }

    public function test_nilai_komponen_bobot_must_total_100(): void
    {
        $dosenUser = User::factory()->create(['role_id' => Role::where('slug', 'dosen')->value('id')]);
        $dosen = Dosen::create(['user_id' => $dosenUser->id, 'nidn' => '01', 'nama' => 'D', 'prodi_id' => $this->prodi->id]);
        $mk = MataKuliah::create(['kode' => 'M1', 'nama' => 'A', 'sks' => 3, 'semester' => 1, 'prodi_id' => $this->prodi->id, 'jenis' => 'wajib']);
        $ruang = Ruang::create(['nama' => 'R', 'kapasitas' => 40]);
        $jadwal = Jadwal::create(['mata_kuliah_id' => $mk->id, 'dosen_id' => $dosen->id, 'ruang_id' => $ruang->id, 'kelas' => 'A', 'hari' => 1, 'jam_mulai' => '08:00', 'jam_selesai' => '09:40', 'semester' => 'ganjil', 'tahun' => 2026, 'kuota' => 40]);

        $this->actingAs($dosenUser)
            ->post(route('dosen.nilai.komponen', $jadwal), [
                'komponen' => [['komponen' => 'UTS', 'bobot' => 60], ['komponen' => 'UAS', 'bobot' => 30]],
            ])->assertSessionHasErrors('komponen');
    }

    // ---------- KEAMANAN ----------

    public function test_sql_injection_in_search_is_safe(): void
    {
        $this->actingAs($this->admin);
        Mahasiswa::create(['nim' => '2026010001', 'nama' => 'Andi', 'angkatan' => 2026, 'prodi_id' => $this->prodi->id, 'status' => 'aktif']);

        // Payload injeksi tidak boleh menyebabkan error & tidak bocor semua baris secara tak terduga
        $res = $this->get(route('akademik.mahasiswa.index', ['search' => "' OR '1'='1"]));
        $res->assertOk()->assertInertia(fn ($p) => $p->has('mahasiswa.data', 0)); // tak ada nama cocok

        // Tabel masih utuh (DROP tak tereksekusi)
        $res2 = $this->get(route('akademik.mahasiswa.index', ['search' => "'); DROP TABLE mahasiswa; --"]));
        $res2->assertOk();
        $this->assertDatabaseHas('mahasiswa', ['nim' => '2026010001']);
    }

    public function test_xss_payload_stored_literally_not_executed(): void
    {
        $this->actingAs($this->admin);
        $payload = '<script>alert(1)</script>';

        $this->post(route('master.fakultas.store'), ['nama' => $payload, 'kode' => 'XSS'])
            ->assertRedirect();

        // Tersimpan apa adanya (React akan meng-escape saat render, bukan disimpan ter-encode aneh)
        $this->assertDatabaseHas('fakultas', ['kode' => 'XSS', 'nama' => $payload]);

        // Saat dikirim ke Inertia, nilainya tetap string mentah (di-escape di sisi React, bukan HTML mentah di response)
        $this->get(route('master.fakultas.index'))
            ->assertOk()
            ->assertInertia(fn ($p) => $p->where(
                'fakultas',
                fn ($list) => collect($list)->contains('nama', $payload),
            ));
    }

    public function test_mass_assignment_role_escalation_blocked(): void
    {
        // Mahasiswa tak bisa menaikkan adminkan dirinya lewat update profil (profil hanya name/email).
        $mhsUser = User::factory()->create(['role_id' => Role::where('slug', 'mahasiswa')->value('id')]);
        $adminRole = Role::where('slug', 'admin')->value('id');

        $this->actingAs($mhsUser)->patch(route('profile.update'), [
            'name' => 'Hacker', 'email' => 'h@sia.test', 'role_id' => $adminRole, 'is_active' => true,
        ]);

        // role_id tidak berubah jadi admin
        $this->assertNotSame($adminRole, $mhsUser->fresh()->role_id);
    }
}
