<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\ResourceController;
use App\Models\Karyawan;
use App\Models\TnaPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DataBankApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);

        $this->admin = User::factory()->create([
            'email' => 'api-admin@donlim.test',
            'password' => Hash::make('secret123'),
        ]);
        $this->admin->assignRole('Super Admin');
    }

    public function test_health_endpoint_is_public_and_protected_endpoints_require_auth(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok');

        $this->getJson('/api/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok');

        $this->getJson('/api/v1/departemens')
            ->assertUnauthorized();

        $this->getJson('/api/departemens')
            ->assertUnauthorized();
    }

    public function test_user_can_login_get_me_and_logout_via_sanctum(): void
    {
        $loginResponse = $this->postJson('/api/v1/login', [
            'email' => 'api-admin@donlim.test',
            'password' => 'secret123',
            'device_name' => 'react-frontend',
        ])->assertOk()
            ->assertJsonStructure(['token_type', 'token', 'user', 'roles', 'permissions']);

        $token = $loginResponse->json('token');

        $this->withToken($token)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'api-admin@donlim.test');

        $this->withToken($token)
            ->postJson('/api/v1/logout')
            ->assertOk();
    }

    public function test_all_registered_model_endpoints_return_200_for_admin(): void
    {
        Sanctum::actingAs($this->admin);

        $this->getJson('/api/v1/resources')
            ->assertOk()
            ->assertJsonStructure(['version', 'resources']);

        foreach (array_keys(ResourceController::RESOURCES) as $resource) {
            $this->getJson("/api/v1/{$resource}")
                ->assertOk();
        }
    }

    public function test_crud_search_filter_and_all_query_work_properly(): void
    {
        Sanctum::actingAs($this->admin);

        // Create
        $createRes = $this->postJson('/api/v1/tna-plans', [
            'title' => 'Pelatihan API React',
            'type' => 'internal',
            'department' => 'IT',
            'estimated_cost' => 5000000,
            'status' => 'planned',
        ])->assertCreated()
            ->assertJsonPath('data.title', 'Pelatihan API React');

        $id = $createRes->json('data.id');

        // Show
        $this->getJson("/api/v1/tna-plans/{$id}")
            ->assertOk()
            ->assertJsonPath('data.title', 'Pelatihan API React');

        // Filter & Search & All
        TnaPlan::create([
            'title' => 'Pelatihan Lainnya',
            'type' => 'external',
            'status' => 'approved',
        ]);

        $this->getJson('/api/v1/tna-plans?type=internal&search=React&all=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Pelatihan API React');

        // Update
        $this->putJson("/api/v1/tna-plans/{$id}", [
            'status' => 'approved',
        ])->assertOk()
            ->assertJsonPath('data.status', 'approved');

        // Delete
        $this->deleteJson("/api/v1/tna-plans/{$id}")
            ->assertOk();

        $this->assertDatabaseMissing('tna_plans', ['id' => $id]);
    }

    public function test_audit_logs_are_readonly_and_karyawan_cannot_mutate_admin_resources(): void
    {
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/v1/audit-logs', [
            'description' => 'Fake entry',
        ])->assertForbidden();

        $empUser = User::factory()->create();
        Karyawan::create([
            'user_id' => $empUser->id,
            'nik' => 'EMP9001',
            'role' => 'karyawan',
        ]);

        Sanctum::actingAs($empUser);

        $this->postJson('/api/v1/departemens', [
            'nama' => 'Unauthorized Dept',
        ])->assertForbidden();
    }
}
