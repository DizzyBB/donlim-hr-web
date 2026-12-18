<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\PermissionDefinition;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAccountSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Pastikan seluruh permission tersedia di guard web
        $allPermissions = PermissionDefinition::allPermissionNames();
        foreach ($allPermissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        // 1. super_admin — akses penuh ke seluruh modul
        $superAdminRole = Role::firstOrCreate([
            'name' => 'super_admin',
            'guard_name' => 'web',
        ]);
        $superAdminRole->syncPermissions($allPermissions);

        // 2. admin_hr — seluruh operasional HR, rekrutmen, psikotes, training, sertifikat & kemitraan
        $adminHrPermissions = array_values(array_diff($allPermissions, [
            'create_roles',
            'edit_roles',
            'delete_roles',
            'delete_users',
        ]));
        $adminHrRole = Role::firstOrCreate([
            'name' => 'admin_hr',
            'guard_name' => 'web',
        ]);
        $adminHrRole->syncPermissions($adminHrPermissions);

        // 3. manajer — monitoring, evaluasi, & approval rekrutmen, training, kemitraan, dan karier
        $manajerPermissions = [
            'view_karyawans',
            'view_departemens',
            'view_jabatans',
            'view_lowongans',
            'create_lowongans',
            'edit_lowongans',
            'view_lamarans',
            'edit_lamarans',
            'view_pemberkasan_mcus',
            'verify_pemberkasan_mcus',
            'edit_pemberkasan_mcus',
            'view_kandidats',
            'view_pesan_kontaks',
            'edit_pesan_kontaks',
            'view_proposal_kemitraans',
            'edit_proposal_kemitraans',
            'view_ujians',
            'view_ujian_tokens',
            'view_hasil_ujians',
            'edit_hasil_ujians',
            'view_psikotes',
            'view_psikotes_tokens',
            'view_hasil_psikotes',
            'edit_hasil_psikotes',
            'view_rooms',
            'view_training_requests',
            'create_training_requests',
            'edit_training_requests',
            'view_tna_plans',
            'create_tna_plans',
            'edit_tna_plans',
            'view_training_agreements',
            'view_compensation_rules',
            'view_training_activities',
            'view_certificates',
            'view_dashboard_widget_certificate',
            'view_career_records',
            'create_career_records',
            'edit_career_records',
            'view_internal_documents',
        ];
        $manajerRole = Role::firstOrCreate([
            'name' => 'manajer',
            'guard_name' => 'web',
        ]);
        $manajerRole->syncPermissions(array_values(array_intersect($manajerPermissions, $allPermissions)));

        // 4. staff — operasional harian (administrasi lamaran, pemberkasan, token, pesan kontak, aktivitas training)
        $staffPermissions = [
            'view_karyawans',
            'view_departemens',
            'view_jabatans',
            'view_lowongans',
            'view_lamarans',
            'create_lamarans',
            'edit_lamarans',
            'view_pemberkasan_mcus',
            'create_pemberkasan_mcus',
            'verify_pemberkasan_mcus',
            'edit_pemberkasan_mcus',
            'view_kandidats',
            'view_pesan_kontaks',
            'edit_pesan_kontaks',
            'view_proposal_kemitraans',
            'edit_proposal_kemitraans',
            'view_ujian_tokens',
            'create_ujian_tokens',
            'view_hasil_ujians',
            'view_psikotes',
            'view_psikotes_tokens',
            'create_psikotes_tokens',
            'view_hasil_psikotes',
            'view_rooms',
            'view_training_requests',
            'create_training_requests',
            'view_training_activities',
            'create_training_activities',
            'edit_training_activities',
            'view_certificates',
            'view_dashboard_widget_certificate',
            'create_certificates',
            'edit_certificates',
            'view_internal_documents',
        ];
        $staffRole = Role::firstOrCreate([
            'name' => 'staff',
            'guard_name' => 'web',
        ]);
        $staffRole->syncPermissions(array_values(array_intersect($staffPermissions, $allPermissions)));

        // Buat / perbarui 4 akun default untuk masing-masing role
        $accounts = [
            [
                'name' => 'Super Admin Donlim',
                'email' => 'superadmin@donlim.com',
                'password' => 'password123',
                'role' => 'super_admin',
            ],
            [
                'name' => 'Admin HR Donlim',
                'email' => 'admin.hr@donlim.com',
                'password' => 'password123',
                'role' => 'admin_hr',
            ],
            [
                'name' => 'Manajer HR Donlim',
                'email' => 'manajer@donlim.com',
                'password' => 'password123',
                'role' => 'manajer',
            ],
            [
                'name' => 'Staff HR Donlim',
                'email' => 'staff@donlim.com',
                'password' => 'password123',
                'role' => 'staff',
            ],
        ];

        foreach ($accounts as $account) {
            $user = User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make($account['password']),
                    'email_verified_at' => now(),
                ]
            );

            $user->syncRoles([$account['role']]);
        }
    }
}
