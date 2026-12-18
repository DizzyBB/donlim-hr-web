<?php

namespace Tests\Feature;

use App\Models\Departemen;
use App\Models\Karyawan;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KaryawanRoleRedirectTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_user_with_karyawan_role_logging_in_via_email_redirects_to_karyawan_dashboard(): void
    {
        $dep = Departemen::first() ?? Departemen::create(['nama' => 'Produksi', 'kode' => 'PRD']);
        $email = 'karyawan_' . uniqid() . '@donlim.com';

        $user = User::factory()->create([
            'email' => $email,
            'password' => Hash::make('password123'),
        ]);

        $roleKaryawan = Role::firstOrCreate(['name' => 'Karyawan', 'guard_name' => 'web']);
        $user->assignRole($roleKaryawan);

        Karyawan::create([
            'user_id' => $user->id,
            'nik' => 'K' . rand(10000, 99999),
            'posisi' => 'Operator',
            'departemen_id' => $dep->id,
            'role' => 'karyawan',
        ]);

        $response = $this->post('/login', [
            'nik' => $email,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('karyawan.dashboard'));
    }

    public function test_karyawan_logging_in_via_nik_redirects_to_karyawan_dashboard(): void
    {
        $dep = Departemen::first() ?? Departemen::create(['nama' => 'Produksi', 'kode' => 'PRD']);
        $nik = 'K' . rand(10000, 99999);

        $user = User::factory()->create([
            'email' => 'nik_' . uniqid() . '@donlim.com',
            'password' => Hash::make('password123'),
        ]);

        Karyawan::create([
            'user_id' => $user->id,
            'nik' => $nik,
            'posisi' => 'Operator',
            'departemen_id' => $dep->id,
            'role' => 'karyawan',
        ]);

        $response = $this->post('/login', [
            'nik' => $nik,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('karyawan.dashboard'));
    }

    public function test_user_with_karyawan_role_accessing_admin_panel_is_redirected_to_karyawan_dashboard(): void
    {
        $dep = Departemen::first() ?? Departemen::create(['nama' => 'Produksi', 'kode' => 'PRD']);

        $user = User::factory()->create([
            'email' => 'karyawan_block_' . uniqid() . '@donlim.com',
        ]);

        $roleKaryawan = Role::firstOrCreate(['name' => 'Karyawan', 'guard_name' => 'web']);
        $user->assignRole($roleKaryawan);

        Karyawan::create([
            'user_id' => $user->id,
            'nik' => 'K' . rand(10000, 99999),
            'posisi' => 'Operator',
            'departemen_id' => $dep->id,
            'role' => 'karyawan',
        ]);

        $response = $this->actingAs($user, 'web')->get('/admin');

        $response->assertRedirect(route('karyawan.dashboard'));
    }

    public function test_user_with_karyawan_role_visiting_login_page_is_redirected_to_karyawan_dashboard(): void
    {
        $dep = Departemen::first() ?? Departemen::create(['nama' => 'Produksi', 'kode' => 'PRD']);

        $user = User::factory()->create([
            'email' => 'karyawan_login_' . uniqid() . '@donlim.com',
        ]);

        $roleKaryawan = Role::firstOrCreate(['name' => 'Karyawan', 'guard_name' => 'web']);
        $user->assignRole($roleKaryawan);

        Karyawan::create([
            'user_id' => $user->id,
            'nik' => 'K' . rand(10000, 99999),
            'posisi' => 'Operator',
            'departemen_id' => $dep->id,
            'role' => 'karyawan',
        ]);

        $response = $this->actingAs($user, 'web')->get('/login');

        $response->assertRedirect(route('karyawan.dashboard'));
    }

    public function test_administrator_logging_in_via_email_redirects_to_admin(): void
    {
        $admin = User::where('email', 'admin@donlim.test')->first();
        if (! $admin) {
            $admin = User::factory()->create([
                'email' => 'admin@donlim.test',
                'password' => Hash::make('password123'),
            ]);
        } else {
            $admin->update(['password' => Hash::make('password123')]);
        }

        if (! $admin->hasRole('Super Admin')) {
            $admin->assignRole('Super Admin');
        }

        $response = $this->post('/login', [
            'nik' => 'admin@donlim.test',
            'password' => 'password123',
        ]);

        $response->assertRedirect(url('/admin'));
    }
}
