<?php

namespace Tests\Feature;

use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Ujians\Pages\ListUjians;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Jalankan seeder role & permissions
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_super_admin_can_access_role_management_list(): void
    {
        $superAdmin = User::where('email', 'admin@donlim.test')->first() ?? User::factory()->create();
        if (! $superAdmin->hasRole('Super Admin')) {
            $superAdmin->assignRole('Super Admin');
        }

        Livewire::actingAs($superAdmin, 'web')
            ->test(ListRoles::class)
            ->assertSuccessful()
            ->assertSee('Super Admin')
            ->assertSee('Karyawan');
    }

    public function test_karyawan_form_hak_akses_uses_roles_from_manajemen_peran(): void
    {
        $superAdmin = User::where('email', 'admin@donlim.test')->first() ?? User::factory()->create();
        if (! $superAdmin->hasRole('Super Admin')) {
            $superAdmin->assignRole('Super Admin');
        }

        Role::firstOrCreate(['name' => 'HR Officer', 'guard_name' => 'web']);

        $this->actingAs($superAdmin)
            ->get('/admin/karyawans/create')
            ->assertSuccessful()
            ->assertSee('Karyawan')
            ->assertSee('Super Admin')
            ->assertSee('HR Officer');
    }

    public function test_super_admin_can_create_new_role_with_permissions(): void
    {
        $superAdmin = $this->getSuperAdmin();

        $roleName = 'Instruktur Pelatihan ' . uniqid();

        Livewire::actingAs($superAdmin, 'web')
            ->test(CreateRole::class)
            ->fillForm([
                'name' => $roleName,
                'permissions' => [
                    'view_ujians',
                    'create_ujians',
                    'view_soals',
                    'create_soals',
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $role = Role::where('name', $roleName)->first();
        $this->assertNotNull($role);
        $this->assertTrue($role->hasPermissionTo('view_ujians'));
        $this->assertTrue($role->hasPermissionTo('create_ujians'));
        $this->assertTrue($role->hasPermissionTo('view_soals'));
        $this->assertTrue($role->hasPermissionTo('create_soals'));
        $this->assertFalse($role->hasPermissionTo('delete_users'));
    }

    public function test_super_admin_can_edit_role_permissions(): void
    {
        $superAdmin = $this->getSuperAdmin();

        $role = Role::firstOrCreate([
            'name' => 'HR Staff ' . uniqid(),
            'guard_name' => 'web',
        ]);
        $role->syncPermissions(['view_karyawans']);

        Livewire::actingAs($superAdmin, 'web')
            ->test(EditRole::class, ['record' => $role->getKey()])
            ->assertSuccessful()
            ->fillForm([
                'permissions' => [
                    'view_karyawans',
                    'create_karyawans',
                    'edit_karyawans',
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $role->refresh();
        $this->assertTrue($role->hasPermissionTo('view_karyawans'));
        $this->assertTrue($role->hasPermissionTo('create_karyawans'));
        $this->assertTrue($role->hasPermissionTo('edit_karyawans'));
        $this->assertFalse($role->hasPermissionTo('delete_karyawans'));
    }

    public function test_user_with_restricted_role_is_enforced_by_policies(): void
    {
        // 1. Buat role penguji khusus yang hanya punya izin view_ujians
        $pengujiRole = Role::firstOrCreate([
            'name' => 'Penguji Ujian ' . uniqid(),
            'guard_name' => 'web',
        ]);
        $pengujiRole->syncPermissions(['view_ujians']);

        $user = User::factory()->create();
        $user->assignRole($pengujiRole);

        // User BISA akses ListUjians
        Livewire::actingAs($user, 'web')
            ->test(ListUjians::class)
            ->assertSuccessful();

        // User TIDAK BISA akses ListUsers (karena tidak punya view_users)
        Livewire::actingAs($user, 'web')
            ->test(ListUsers::class)
            ->assertForbidden();

        // User TIDAK BISA akses ListRoles
        Livewire::actingAs($user, 'web')
            ->test(ListRoles::class)
            ->assertForbidden();
    }

    public function test_user_without_roles_is_forbidden_from_role_resource(): void
    {
        $regularUser = User::factory()->create();

        Livewire::actingAs($regularUser, 'web')
            ->test(ListRoles::class)
            ->assertForbidden();
    }

    public function test_super_admin_role_cannot_be_deleted(): void
    {
        $superAdmin = $this->getSuperAdmin();

        $superAdminRole = Role::where('name', 'Super Admin')->first();

        Livewire::actingAs($superAdmin, 'web')
            ->test(ListRoles::class)
            ->assertTableActionHidden('delete', $superAdminRole);
    }

    public function test_role_with_assigned_users_cannot_be_deleted(): void
    {
        $superAdmin = $this->getSuperAdmin();

        $role = Role::firstOrCreate([
            'name' => 'Trainer Aktif ' . uniqid(),
            'guard_name' => 'web',
        ]);

        $trainerUser = User::factory()->create();
        $trainerUser->assignRole($role);

        Livewire::actingAs($superAdmin, 'web')
            ->test(ListRoles::class)
            ->callTableAction('delete', $role);

        // Role tetap ada karena memiliki user yang ditugaskan
        $this->assertNotNull(Role::where('id', $role->id)->first());
    }

    public function test_user_form_can_assign_roles(): void
    {
        $superAdmin = $this->getSuperAdmin();

        $testRole = Role::firstOrCreate([
            'name' => 'Auditor ' . uniqid(),
            'guard_name' => 'web',
        ]);

        $newUser = User::factory()->create();

        Livewire::actingAs($superAdmin, 'web')
            ->test(\App\Filament\Resources\Users\Pages\EditUser::class, ['record' => $newUser->getKey()])
            ->assertSuccessful()
            ->fillForm([
                'roles' => [$testRole->id],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $newUser->refresh();
        $this->assertTrue($newUser->hasRole($testRole->name));
    }

    private function getSuperAdmin(): User
    {
        $superAdmin = User::where('email', 'admin@donlim.test')->first()
            ?? User::factory()->create(['email' => 'admin@donlim.test']);

        if (! $superAdmin->hasRole('Super Admin')) {
            $superAdmin->assignRole('Super Admin');
        }

        return $superAdmin;
    }
}
