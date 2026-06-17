<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'admin' => 'Administrator',
            'pimpinan' => 'Pimpinan',
            'staf' => 'Staf Akademik',
            'dosen' => 'Dosen',
            'mahasiswa' => 'Mahasiswa',
        ];

        foreach ($roles as $slug => $name) {
            Role::updateOrCreate(['slug' => $slug], ['name' => $name]);
        }

        $permissions = [
            'user.manage' => 'Kelola Pengguna',
            'mahasiswa.manage' => 'Kelola Mahasiswa',
            'dosen.manage' => 'Kelola Dosen & Staf',
            'akademik.manage' => 'Kelola Akademik & Kurikulum',
            'jadwal.manage' => 'Kelola Jadwal',
            'krs.fill' => 'Isi KRS',
            'krs.approve' => 'Setujui KRS',
            'presensi.manage' => 'Kelola Presensi',
            'nilai.input' => 'Input Nilai',
            'keuangan.manage' => 'Kelola Keuangan',
            'wisuda.manage' => 'Kelola Wisuda',
            'laporan.view' => 'Lihat Laporan',
        ];

        foreach ($permissions as $slug => $name) {
            Permission::updateOrCreate(['slug' => $slug], ['name' => $name]);
        }

        $map = [
            'admin' => array_keys($permissions),
            'pimpinan' => ['laporan.view'],
            'staf' => [
                'mahasiswa.manage', 'dosen.manage', 'akademik.manage',
                'jadwal.manage', 'keuangan.manage', 'wisuda.manage', 'laporan.view',
            ],
            'dosen' => ['krs.approve', 'presensi.manage', 'nilai.input'],
            'mahasiswa' => ['krs.fill'],
        ];

        foreach ($map as $roleSlug => $permSlugs) {
            $role = Role::where('slug', $roleSlug)->first();
            $ids = Permission::whereIn('slug', $permSlugs)->pluck('id');
            $role->permissions()->sync($ids);
        }
    }
}
