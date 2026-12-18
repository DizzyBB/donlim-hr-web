<?php

namespace Database\Seeders;

use App\Models\Departemen;
use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleAndPermissionSeeder::class,
            RoleAccountSeeder::class,
        ]);

        // 1. Akun Super Admin permanen
        $admin = User::firstOrCreate(
            ['email' => 'admin@donlim.com'],
            [
                'name' => 'Super Admin Donlim',
                'password' => Hash::make('password123'),
            ]
        );

        if (! $admin->hasRole('Super Admin')) {
            $admin->assignRole('Super Admin');
        }

        // 2. Akun Karyawan permanen
        $dept = Departemen::firstOrCreate(['nama' => 'Human Resources']);

        Jabatan::firstOrCreate(['nama' => 'Staff']);

        $karyawanUser = User::firstOrCreate(
            ['email' => 'karyawan@donlim.com'],
            [
                'name' => 'Karyawan Demo Donlim',
                'password' => Hash::make('password123'),
            ]
        );

        $karyawan = Karyawan::firstOrCreate(
            ['nik' => 'KRY0001'],
            [
                'user_id' => $karyawanUser->id,
                'departemen_id' => $dept->id,
                'jabatan' => 'Staff',
                'role' => 'Karyawan',
            ]
        );
        $karyawan->syncUserRole();
    }
}
