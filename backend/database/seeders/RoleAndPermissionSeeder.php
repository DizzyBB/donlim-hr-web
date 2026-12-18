<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\PermissionDefinition;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Buat seluruh permissions untuk guard web
        $allPermissions = PermissionDefinition::allPermissionNames();
        foreach ($allPermissions as $permName) {
            Permission::firstOrCreate([
                'name' => $permName,
                'guard_name' => 'web',
            ]);
        }

        // 2. Buat Peran: Super Admin & Karyawan
        $superAdmin = Role::firstOrCreate([
            'name' => 'Super Admin',
            'guard_name' => 'web',
        ]);
        $superAdmin->syncPermissions($allPermissions);

        Role::firstOrCreate([
            'name' => 'Karyawan',
            'guard_name' => 'web',
        ]);

        Role::firstOrCreate([
            'name' => 'Kandidat',
            'guard_name' => 'web',
        ]);

        // 3. Pasangkan peran Super Admin ke user admin@donlim.test jika ada
        $adminUser = User::where('email', 'admin@donlim.test')->first();
        if ($adminUser && ! $adminUser->hasRole('Super Admin')) {
            $adminUser->assignRole($superAdmin);
        }

        // Jika tidak ada user admin sama sekali, ambil user pertama
        if (! $adminUser) {
            $firstUser = User::first();
            if ($firstUser && ! $firstUser->hasRole('Super Admin')) {
                $firstUser->assignRole($superAdmin);
            }
        }
    }
}
