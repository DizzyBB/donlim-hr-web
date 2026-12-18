<?php

namespace Tests\Feature;

use App\Filament\Resources\CareerRecords\Pages\ListCareerRecords;
use App\Models\CareerRecord;
use App\Models\Karyawan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CareerRecordsPageTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Karyawan $karyawan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);

        $this->admin = User::firstOrCreate(
            ['email' => 'admin_career_test@donlim.test'],
            [
                'name' => 'Admin Career Test',
                'password' => bcrypt('password123'),
            ]
        );

        if (! $this->admin->hasRole('Super Admin')) {
            $this->admin->assignRole('Super Admin');
        }

        $userKaryawan = User::factory()->create(['name' => 'Rina Kusuma']);
        $this->karyawan = Karyawan::create([
            'user_id' => $userKaryawan->id,
            'nik' => 'KRY555',
            'posisi' => 'Operator',
            'role' => 'karyawan',
        ]);
    }

    public function test_admin_can_render_career_records_page(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/career-records')
            ->assertStatus(200);
    }

    public function test_career_records_quick_actions_filter_and_export_excel(): void
    {
        $rec2026 = CareerRecord::create([
            'karyawan_id' => $this->karyawan->id,
            'type' => 'promotion',
            'title' => 'Promosi Leader Produksi',
            'from_value' => 'Operator',
            'to_value' => 'Leader',
            'effective_date' => '2026-12-01',
            'status' => 'pending',
        ]);

        $rec2025 = CareerRecord::create([
            'karyawan_id' => $this->karyawan->id,
            'type' => 'mutation',
            'title' => 'Mutasi Line B',
            'from_value' => 'Line A',
            'to_value' => 'Line B',
            'effective_date' => '2025-10-01',
            'status' => 'completed',
        ]);

        $this->actingAs($this->admin);

        Livewire::test(ListCareerRecords::class)
            ->assertCanSeeTableRecords([$rec2026, $rec2025])
            ->filterTable('effective_year', '2026')
            ->assertCanSeeTableRecords([$rec2026])
            ->assertCanNotSeeTableRecords([$rec2025])
            ->callTableAction('approve', $rec2026)
            ->callAction('exportCareerRecords')
            ->assertFileDownloaded();

        $this->assertDatabaseHas('career_records', [
            'id' => $rec2026->id,
            'status' => 'approved',
        ]);
    }
}
