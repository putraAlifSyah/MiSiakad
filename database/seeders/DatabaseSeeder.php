<?php

namespace Database\Seeders;

use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(RbacSeeder::class);

        $roleId = fn (string $slug) => Role::where('slug', $slug)->value('id');

        $admin = User::updateOrCreate(
            ['email' => 'admin@sia.test'],
            ['name' => 'Administrator', 'password' => Hash::make('password'), 'role_id' => $roleId('admin'), 'is_active' => true],
        );

        User::updateOrCreate(
            ['email' => 'pimpinan@sia.test'],
            ['name' => 'Pimpinan Kampus', 'password' => Hash::make('password'), 'role_id' => $roleId('pimpinan'), 'is_active' => true],
        );

        User::updateOrCreate(
            ['email' => 'staf@sia.test'],
            ['name' => 'Staf Akademik', 'password' => Hash::make('password'), 'role_id' => $roleId('staf'), 'is_active' => true],
        );

        // Struktur contoh
        $fakultas = Fakultas::updateOrCreate(['kode' => 'FT'], ['nama' => 'Fakultas Teknik']);
        $prodi = Prodi::updateOrCreate(
            ['kode' => 'TIF'],
            ['nama' => 'Teknik Informatika', 'fakultas_id' => $fakultas->id, 'jenjang' => 'S1', 'akreditasi' => 'B'],
        );

        // Dosen contoh
        $dosenUser = User::updateOrCreate(
            ['email' => 'dosen@sia.test'],
            ['name' => 'Dr. Budi Santoso', 'password' => Hash::make('password'), 'role_id' => $roleId('dosen'), 'is_active' => true],
        );
        $dosen = Dosen::updateOrCreate(
            ['nidn' => '0012345678'],
            ['user_id' => $dosenUser->id, 'nama' => 'Dr. Budi Santoso', 'prodi_id' => $prodi->id, 'jabatan' => 'Lektor'],
        );

        // Mahasiswa contoh
        $mhsUser = User::updateOrCreate(
            ['email' => 'mahasiswa@sia.test'],
            ['name' => 'Andi Wijaya', 'password' => Hash::make('password'), 'role_id' => $roleId('mahasiswa'), 'is_active' => true],
        );
        Mahasiswa::updateOrCreate(
            ['nim' => '2026010001'],
            ['user_id' => $mhsUser->id, 'nama' => 'Andi Wijaya', 'angkatan' => 2026, 'prodi_id' => $prodi->id, 'dosen_wali_id' => $dosen->id, 'status' => 'aktif'],
        );

        // Data akademik contoh: ruang, mata kuliah, & jadwal (semester ganjil 2026)
        // agar alur KRS bisa langsung dicoba.
        $ruang = \App\Models\Ruang::updateOrCreate(['nama' => 'R101'], ['kapasitas' => 40, 'gedung' => 'Gedung A']);

        $mkSamples = [
            ['kode' => 'TIF101', 'nama' => 'Algoritma & Pemrograman', 'sks' => 3],
            ['kode' => 'TIF102', 'nama' => 'Matematika Diskrit', 'sks' => 3],
            ['kode' => 'TIF103', 'nama' => 'Pengantar Teknologi Informasi', 'sks' => 2],
        ];

        foreach ($mkSamples as $i => $sample) {
            $mk = \App\Models\MataKuliah::updateOrCreate(
                ['kode' => $sample['kode']],
                ['nama' => $sample['nama'], 'sks' => $sample['sks'], 'semester' => 1, 'prodi_id' => $prodi->id, 'jenis' => 'wajib'],
            );

            \App\Models\Jadwal::updateOrCreate(
                ['mata_kuliah_id' => $mk->id, 'semester' => 'ganjil', 'tahun' => 2026, 'kelas' => 'A'],
                [
                    'dosen_id' => $dosen->id,
                    'ruang_id' => $ruang->id,
                    'hari' => $i + 1,
                    'jam_mulai' => sprintf('%02d:00:00', 8 + $i * 2),
                    'jam_selesai' => sprintf('%02d:40:00', 9 + $i * 2),
                    'kuota' => 40,
                ],
            );
        }
    }
}
