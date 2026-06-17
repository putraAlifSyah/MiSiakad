<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Jadwal;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Nilai;
use App\Models\Pertemuan;
use App\Models\Prodi;
use App\Models\Role;
use App\Models\Ruang;
use App\Models\Tagihan;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Menjalankan satu siklus akademik penuh melalui endpoint HTTP nyata,
 * memverifikasi integrasi lintas modul (admin → mahasiswa → dosen → keuangan).
 */
class FullLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_academic_lifecycle(): void
    {
        $this->seed(RbacSeeder::class);
        $roleId = fn ($s) => Role::where('slug', $s)->value('id');

        $admin = User::factory()->create(['role_id' => $roleId('admin')]);
        $staf = User::factory()->create(['role_id' => $roleId('staf')]);

        // === 1. ADMIN: master data ===
        $this->actingAs($admin);
        $this->post(route('master.fakultas.store'), ['nama' => 'Fakultas Teknik', 'kode' => 'FT'])->assertRedirect();
        $fakultas = Fakultas::firstWhere('kode', 'FT');

        $this->post(route('master.prodi.store'), ['nama' => 'Informatika', 'kode' => 'TIF', 'fakultas_id' => $fakultas->id, 'jenjang' => 'S1', 'akreditasi' => 'A'])->assertRedirect();
        $prodi = Prodi::firstWhere('kode', 'TIF');

        $this->post(route('master.ruang.store'), ['nama' => 'R101', 'kapasitas' => 40, 'gedung' => 'A'])->assertRedirect();
        $ruang = Ruang::firstWhere('nama', 'R101');

        // Dosen + akun
        $this->post(route('sdm.dosen.store'), ['nama' => 'Dr. Budi', 'email' => 'budi@sia.test', 'nidn' => '0011223344', 'prodi_id' => $prodi->id, 'jabatan' => 'Lektor', 'golongan' => 'III/c'])->assertRedirect();
        $dosen = Dosen::firstWhere('nidn', '0011223344');
        $dosenUser = $dosen->user;

        // Mahasiswa + akun (NIM auto)
        $this->post(route('akademik.mahasiswa.store'), ['nama' => 'Andi', 'email' => 'andi@sia.test', 'angkatan' => 2026, 'prodi_id' => $prodi->id, 'status' => 'aktif'])->assertRedirect();
        $mahasiswa = Mahasiswa::firstWhere('nama', 'Andi');
        $mahasiswa->update(['dosen_wali_id' => $dosen->id]);
        $mhsUser = $mahasiswa->user;
        $this->assertNotNull($mahasiswa->nim);

        // Mata kuliah
        $this->post(route('akademik.mata-kuliah.store'), ['kode' => 'TIF101', 'nama' => 'Algoritma', 'sks' => 3, 'semester' => 1, 'prodi_id' => $prodi->id, 'jenis' => 'wajib'])->assertRedirect();
        $mk = MataKuliah::firstWhere('kode', 'TIF101');

        // Jadwal
        $this->post(route('akademik.jadwal.store'), ['mata_kuliah_id' => $mk->id, 'dosen_id' => $dosen->id, 'ruang_id' => $ruang->id, 'kelas' => 'A', 'hari' => 1, 'jam_mulai' => '08:00', 'jam_selesai' => '09:40', 'semester' => 'ganjil', 'tahun' => 2026, 'kuota' => 40])->assertRedirect();
        $jadwal = Jadwal::firstWhere('mata_kuliah_id', $mk->id);

        // === 2. MAHASISWA: isi KRS ===
        $this->actingAs($mhsUser);
        $this->post(route('krs.store'), ['semester' => 'ganjil', 'tahun' => 2026])->assertRedirect();
        $krs = Krs::firstWhere('mahasiswa_id', $mahasiswa->id);
        $this->post(route('krs.detail.add', $krs), ['jadwal_id' => $jadwal->id])->assertSessionHasNoErrors();
        $this->post(route('krs.submit', $krs))->assertRedirect(route('krs.index'));
        $this->assertSame('diajukan', $krs->fresh()->status);

        // === 3. DOSEN: setujui KRS ===
        $this->actingAs($dosenUser);
        $this->put(route('dosen.krs.approve', $krs))->assertRedirect();
        $this->assertSame('disetujui', $krs->fresh()->status);
        // Notifikasi terkirim ke mahasiswa
        $this->assertDatabaseHas('app_notifications', ['user_id' => $mhsUser->id, 'title' => 'KRS Disetujui']);

        // === 4. DOSEN: presensi ===
        $this->post(route('dosen.presensi.pertemuan.store', $jadwal), ['pertemuan_ke' => 1, 'tanggal' => '2026-09-01', 'materi' => 'Intro'])->assertRedirect();
        $pertemuan = Pertemuan::firstWhere('jadwal_id', $jadwal->id);
        $this->post(route('dosen.presensi.pertemuan.save', $pertemuan), ['presensi' => [['mahasiswa_id' => $mahasiswa->id, 'status' => 'hadir']]])->assertRedirect();
        $this->assertDatabaseHas('presensi', ['pertemuan_id' => $pertemuan->id, 'mahasiswa_id' => $mahasiswa->id, 'status' => 'hadir']);

        // === 5. MAHASISWA: presensi mandiri via QR (pertemuan kedua) ===
        $this->actingAs($dosenUser);
        $this->post(route('dosen.presensi.pertemuan.store', $jadwal), ['pertemuan_ke' => 2, 'tanggal' => '2026-09-08'])->assertRedirect();
        $pertemuan2 = Pertemuan::where('jadwal_id', $jadwal->id)->where('pertemuan_ke', 2)->first();
        $this->actingAs($mhsUser);
        $this->post(route('presensi.scan.submit', $pertemuan2->qr_token))->assertRedirect();
        $this->assertDatabaseHas('presensi', ['pertemuan_id' => $pertemuan2->id, 'mahasiswa_id' => $mahasiswa->id, 'status' => 'hadir']);

        // === 6. DOSEN: input & kunci nilai ===
        $this->actingAs($dosenUser);
        $this->post(route('dosen.nilai.komponen', $jadwal), ['komponen' => [['komponen' => 'Tugas', 'bobot' => 30], ['komponen' => 'UTS', 'bobot' => 30], ['komponen' => 'UAS', 'bobot' => 40]]])->assertSessionHasNoErrors();
        $this->post(route('dosen.nilai.save', $jadwal), ['rows' => [['mahasiswa_id' => $mahasiswa->id, 'scores' => ['Tugas' => 80, 'UTS' => 70, 'UAS' => 90]]]])->assertSessionHasNoErrors();
        $nilai = Nilai::where('mahasiswa_id', $mahasiswa->id)->first();
        $this->assertSame('A', $nilai->nilai_huruf);
        $this->post(route('dosen.nilai.lock', $jadwal))->assertSessionHasNoErrors();
        $this->assertTrue($nilai->fresh()->locked);

        // === 7. MAHASISWA: lihat KHS & cetak transkrip ===
        $this->actingAs($mhsUser);
        $this->get(route('nilai.index'))->assertOk();
        $this->get(route('nilai.khs', ['ganjil', 2026]))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('nilai.transkrip'))->assertOk()->assertHeader('content-type', 'application/pdf');

        // === 8. STAF: generate tagihan ===
        $this->actingAs($staf);
        $this->post(route('keuangan.tagihan.generate'), ['prodi_id' => $prodi->id, 'semester' => 'ganjil', 'tahun' => 2026, 'jenis' => 'spp', 'jumlah' => 5000000, 'due_date' => '2026-09-01'])->assertRedirect();
        $tagihan = Tagihan::where('mahasiswa_id', $mahasiswa->id)->first();
        $this->assertNotNull($tagihan);

        // === 9. MAHASISWA: bayar + bukti ===
        $this->actingAs($mhsUser);
        $this->post(route('keuangan.pay', $tagihan), ['metode' => 'va'])->assertRedirect();
        $this->assertSame('lunas', $tagihan->fresh()->status);
        $pembayaran = $tagihan->pembayaran()->where('status', 'sukses')->first();
        $this->get(route('keuangan.bukti', $pembayaran))->assertOk()->assertHeader('content-type', 'application/pdf');

        // === 10. Dashboard tiap aktor merefleksikan data ===
        $this->actingAs($mhsUser)->get(route('dashboard'))->assertOk()
            ->assertInertia(fn ($p) => $p->where('role', 'mahasiswa')->where('stats.ipk', 4));
        $this->actingAs($dosenUser)->get(route('dashboard'))->assertOk()
            ->assertInertia(fn ($p) => $p->where('stats.kelas_diampu', 1));
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()
            ->assertInertia(fn ($p) => $p->where('stats.mahasiswa_aktif', 1));
    }
}
