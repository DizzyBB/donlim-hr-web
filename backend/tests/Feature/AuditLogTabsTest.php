<?php

namespace Tests\Feature;

use App\Filament\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AuditLogTabsTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_log_page_renders_filter_tabs_with_counts(): void
    {
        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        Activity::create([
            'log_name' => 'lamaran',
            'description' => 'Membuat lamaran baru',
            'event' => 'created',
            'causer_type' => User::class,
            'causer_id' => $admin->id,
        ]);

        Activity::create([
            'log_name' => 'auth',
            'description' => 'Admin login',
            'event' => 'login',
            'causer_type' => User::class,
            'causer_id' => $admin->id,
        ]);

        $this->actingAs($admin);

        Livewire::test(ListAuditLogs::class)
            ->assertOk()
            ->assertSee('Semua')
            ->assertSee('Hari Ini')
            ->assertSee('Dibuat')
            ->assertSee('Diubah')
            ->assertSee('Dihapus')
            ->assertSee('Login / Logout');
    }
}
