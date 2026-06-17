<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route as RouteFacade;
use Tests\TestCase;

/**
 * Setiap route mutasi (POST/PUT/PATCH/DELETE) harus menolak user tanpa hak.
 * Pimpinan hanya punya 'laporan.view' (GET) → TIDAK boleh berhasil mutasi apa pun.
 */
class MutationAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_pimpinan_blocked_from_every_mutation(): void
    {
        $this->seed(RbacSeeder::class);
        $pimpinan = User::factory()->create([
            'role_id' => Role::where('slug', 'pimpinan')->value('id'),
        ]);

        // Param dummy (route model binding akan 404 jika tak ada — itu pun bukan 2xx, tetap aman)
        $params = [
            'user' => 1, 'krs' => 1, 'jadwal' => 1, 'jadwalUjian' => 1, 'pertemuan' => 1,
            'mahasiswa' => 1, 'dosen' => 1, 'staf' => 1, 'mataKuliah' => 1, 'kurikulum' => 1,
            'fakulta' => 1, 'prodi' => 1, 'ruang' => 1, 'tagihan' => 1, 'pembayaran' => 1,
            'beasiswa' => 1, 'wisuda' => 1, 'pendaftaran' => 1, 'notification' => 1,
            'pengumuman' => 1, 'surat' => 1, 'noIjazah' => 'X', 'semester' => 'ganjil',
            'tahun' => 2026, 'token' => 'tok', 'detailId' => 1, 'dokumenId' => 'd',
        ];

        $allowed = [];   // route bocor (2xx) -> bug
        $tested = 0;

        foreach (RouteFacade::getRoutes() as $route) {
            $methods = array_diff($route->methods(), ['GET', 'HEAD', 'OPTIONS']);
            if (empty($methods)) {
                continue;
            }
            $uri = $route->uri();
            if (str_starts_with($uri, 'api/') || str_starts_with($uri, '_')) {
                continue; // callback gateway diuji terpisah
            }
            // Lewati auth routes (login/logout/register/password) — bukan bagian RBAC modul
            $name = $route->getName() ?? '';
            if (in_array($uri, ['login', 'logout', 'register', 'reset-password', 'forgot-password', 'email/verification-notification'], true)) {
                continue;
            }

            $args = [];
            $missing = false;
            foreach ($route->parameterNames() as $p) {
                if (! array_key_exists($p, $params)) {
                    $missing = true;
                    break;
                }
                $args[$p] = $params[$p];
            }
            if ($missing) {
                continue;
            }

            $url = '/'.ltrim($route->uri(), '/');
            foreach ($route->parameterNames() as $p) {
                $url = preg_replace('/\{'.$p.'\??\}/', (string) $args[$p], $url);
            }

            $method = strtolower($methods[array_key_first($methods)] ?: reset($methods));
            $tested++;

            $res = $this->actingAs($pimpinan)->call($method, $url, ['_token' => 'x']);
            $status = $res->getStatusCode();

            // Boleh: 403 (ditolak), 302 (redirect/validation back), 404 (binding), 419 (csrf)
            // Tidak boleh: 200/201 (berhasil mutasi)
            if (in_array($status, [200, 201], true)) {
                $allowed[] = "{$method} {$url} ({$name}) -> {$status}";
            }
        }

        $this->assertGreaterThan(40, $tested, 'Terlalu sedikit mutasi diuji.');
        $this->assertEmpty($allowed, "Mutasi BOCOR ke pimpinan:\n".implode("\n", $allowed));
    }

    public function test_mahasiswa_cannot_mutate_admin_staf_dosen_resources(): void
    {
        $this->seed(RbacSeeder::class);
        $mhs = User::factory()->create([
            'role_id' => Role::where('slug', 'mahasiswa')->value('id'),
        ]);

        // Sampel endpoint sensitif lintas role
        $cases = [
            ['post', '/admin/users'],
            ['post', '/akademik/mahasiswa'],
            ['post', '/sdm/dosen'],
            ['post', '/master/fakultas'],
            ['post', '/keuangan/tagihan/generate'],
            ['post', '/kelola-wisuda'],
            ['post', '/pengumuman'],
            ['post', '/akademik/jadwal'],
        ];

        foreach ($cases as [$m, $url]) {
            $status = $this->actingAs($mhs)->call($m, $url, ['_token' => 'x'])->getStatusCode();
            $this->assertNotContains($status, [200, 201], "BOCOR: {$m} {$url} -> {$status}");
        }
    }
}
