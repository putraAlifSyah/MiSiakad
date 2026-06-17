<?php

namespace Tests\Feature\Keuangan;

use App\Models\Fakultas;
use App\Models\Mahasiswa;
use App\Models\Pembayaran;
use App\Models\Prodi;
use App\Models\Role;
use App\Models\Tagihan;
use App\Models\User;
use App\Services\DendaCalculator;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeuanganTest extends TestCase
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
        $this->mahasiswa = Mahasiswa::create(['user_id' => $this->mhsUser->id, 'nim' => '2026010001', 'nama' => 'Andi', 'angkatan' => 2026, 'prodi_id' => $this->prodi->id, 'status' => 'aktif']);
    }

    private function actingAsRole(string $slug): User
    {
        $user = User::factory()->create(['role_id' => Role::where('slug', $slug)->value('id')]);
        $this->actingAs($user);

        return $user;
    }

    public function test_staf_can_generate_bulk_tagihan(): void
    {
        // Mahasiswa kedua di prodi sama
        $u2 = User::factory()->create(['role_id' => Role::where('slug', 'mahasiswa')->value('id')]);
        Mahasiswa::create(['user_id' => $u2->id, 'nim' => '2026010002', 'nama' => 'Budi', 'angkatan' => 2026, 'prodi_id' => $this->prodi->id, 'status' => 'aktif']);

        $this->actingAsRole('staf');
        $this->post(route('keuangan.tagihan.generate'), [
            'prodi_id' => $this->prodi->id, 'semester' => 'ganjil', 'tahun' => 2026,
            'jenis' => 'spp', 'jumlah' => 5000000, 'due_date' => '2026-09-01',
        ])->assertRedirect();

        $this->assertSame(2, Tagihan::count());
    }

    public function test_generate_skips_duplicates(): void
    {
        Tagihan::create(['mahasiswa_id' => $this->mahasiswa->id, 'semester' => 'ganjil', 'tahun' => 2026, 'jenis' => 'spp', 'jumlah' => 5000000, 'status' => 'belum_bayar', 'due_date' => '2026-09-01']);

        $this->actingAsRole('staf');
        $this->post(route('keuangan.tagihan.generate'), [
            'semester' => 'ganjil', 'tahun' => 2026, 'jenis' => 'spp', 'jumlah' => 5000000, 'due_date' => '2026-09-01',
        ])->assertRedirect();

        $this->assertSame(1, Tagihan::count());
    }

    public function test_denda_calculated_for_overdue(): void
    {
        $tagihan = Tagihan::create(['mahasiswa_id' => $this->mahasiswa->id, 'semester' => 'ganjil', 'tahun' => 2026, 'jenis' => 'spp', 'jumlah' => 1000000, 'status' => 'belum_bayar', 'due_date' => now()->subDays(5)->toDateString()]);

        $this->assertSame(50000.0, DendaCalculator::for($tagihan)); // 5%
        $this->assertSame(1050000.0, DendaCalculator::totalTagihan($tagihan));
    }

    public function test_no_denda_before_due_date(): void
    {
        $tagihan = Tagihan::create(['mahasiswa_id' => $this->mahasiswa->id, 'semester' => 'ganjil', 'tahun' => 2026, 'jenis' => 'spp', 'jumlah' => 1000000, 'status' => 'belum_bayar', 'due_date' => now()->addDays(5)->toDateString()]);

        $this->assertSame(0.0, DendaCalculator::for($tagihan));
    }

    public function test_mahasiswa_can_pay_and_get_receipt(): void
    {
        $tagihan = Tagihan::create(['mahasiswa_id' => $this->mahasiswa->id, 'semester' => 'ganjil', 'tahun' => 2026, 'jenis' => 'spp', 'jumlah' => 1000000, 'status' => 'belum_bayar', 'due_date' => '2026-09-01']);

        $this->actingAs($this->mhsUser);
        $this->post(route('keuangan.pay', $tagihan), ['metode' => 'va'])->assertRedirect();

        $this->assertSame('lunas', $tagihan->fresh()->status);
        $pembayaran = Pembayaran::where('tagihan_id', $tagihan->id)->first();
        $this->assertSame('sukses', $pembayaran->status);

        $this->get(route('keuangan.bukti', $pembayaran))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_payment_includes_denda(): void
    {
        $tagihan = Tagihan::create(['mahasiswa_id' => $this->mahasiswa->id, 'semester' => 'ganjil', 'tahun' => 2026, 'jenis' => 'spp', 'jumlah' => 1000000, 'status' => 'belum_bayar', 'due_date' => now()->subDays(10)->toDateString()]);

        $this->actingAs($this->mhsUser);
        $this->post(route('keuangan.pay', $tagihan), ['metode' => 'transfer'])->assertRedirect();

        $pembayaran = Pembayaran::where('tagihan_id', $tagihan->id)->first();
        $this->assertSame('1050000.00', $pembayaran->jumlah); // termasuk denda 5%
        $this->assertSame('lunas', $tagihan->fresh()->status);
    }

    public function test_gateway_callback_marks_payment(): void
    {
        $tagihan = Tagihan::create(['mahasiswa_id' => $this->mahasiswa->id, 'semester' => 'ganjil', 'tahun' => 2026, 'jenis' => 'spp', 'jumlah' => 1000000, 'status' => 'belum_bayar', 'due_date' => '2026-09-01']);
        $pembayaran = $tagihan->pembayaran()->create(['jumlah' => 1000000, 'metode' => 'va', 'transaction_id' => 'SIM-ABC123', 'status' => 'pending']);

        $this->postJson(route('api.pembayaran.callback'), [
            'transaction_id' => 'SIM-ABC123', 'status' => 'sukses',
        ])->assertOk();

        $this->assertSame('sukses', $pembayaran->fresh()->status);
        $this->assertSame('lunas', $tagihan->fresh()->status);
    }

    public function test_beasiswa_reduces_tagihan(): void
    {
        $tagihan = Tagihan::create(['mahasiswa_id' => $this->mahasiswa->id, 'semester' => 'ganjil', 'tahun' => 2026, 'jenis' => 'spp', 'jumlah' => 5000000, 'status' => 'belum_bayar', 'due_date' => '2026-09-01']);

        $this->actingAsRole('staf');
        $this->post(route('keuangan.beasiswa.store'), [
            'mahasiswa_id' => $this->mahasiswa->id, 'nama' => 'Bidikmisi',
            'jumlah' => 2000000, 'tagihan_id' => $tagihan->id,
        ])->assertRedirect();

        $this->assertSame('3000000.00', $tagihan->fresh()->jumlah);
        $this->assertDatabaseHas('beasiswa', ['nama' => 'Bidikmisi']);
    }

    public function test_mahasiswa_cannot_access_staf_keuangan(): void
    {
        $this->actingAs($this->mhsUser);
        $this->get(route('keuangan.tagihan.index'))->assertForbidden();
    }
}
