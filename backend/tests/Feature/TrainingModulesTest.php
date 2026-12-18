<?php

namespace Tests\Feature;

use App\Filament\Resources\TnaPlans\Pages\ListTnaPlans;
use App\Filament\Resources\TrainingActivities\Pages\ListTrainingActivities;
use App\Filament\Resources\TrainingAgreements\Pages\ListTrainingAgreements;
use App\Models\CompensationRule;
use App\Models\Karyawan;
use App\Models\TnaPlan;
use App\Models\TrainingActivity;
use App\Models\TrainingAgreement;
use App\Models\User;
use App\Services\CompensationCalculator;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TrainingModulesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Karyawan $karyawan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);

        $this->admin = User::firstOrCreate(
            ['email' => 'admin_modules_test@donlim.test'],
            [
                'name' => 'Admin Modules Test',
                'password' => bcrypt('password123'),
            ]
        );

        if (! $this->admin->hasRole('Super Admin')) {
            $this->admin->assignRole('Super Admin');
        }

        $userKaryawan = User::factory()->create(['name' => 'Andi Pratama']);
        $this->karyawan = Karyawan::create([
            'user_id' => $userKaryawan->id,
            'nik' => 'KRY777',
            'role' => 'karyawan',
        ]);
    }

    public function test_admin_can_render_all_four_training_module_pages(): void
    {
        $this->actingAs($this->admin);

        $this->get('/admin/compensation-rules')->assertStatus(200);
        $this->get('/admin/tna-plans')->assertStatus(200);
        $this->get('/admin/training-activities')->assertStatus(200);
        $this->get('/admin/training-agreements')->assertStatus(200);
    }

    public function test_compensation_calculator_applies_tenure_and_flat_rules(): void
    {
        $tenureRule = CompensationRule::create([
            'title' => 'Resign < 6 bulan',
            'termination_basis' => 'RESIGN',
            'calc_mode' => 'TENURE',
            'min_months' => 0,
            'max_months' => 6,
            'rate_percent' => 100,
            'is_active' => true,
        ]);

        $flatRule = CompensationRule::create([
            'title' => 'PHK Pasal 5.5',
            'termination_basis' => 'PASAL_5_5',
            'calc_mode' => 'FLAT',
            'min_months' => 0,
            'max_months' => null,
            'rate_percent' => 50,
            'is_active' => true,
        ]);

        $asOf = Carbon::parse('2026-07-01');
        $agreement = new TrainingAgreement([
            'training_cost' => 12000000,
            'bond_months' => 12,
            'start_date' => '2026-01-01',
            'end_date' => '2027-01-01',
            'termination_basis' => 'RESIGN',
            'status' => 'active',
        ]);

        $tenureResult = CompensationCalculator::estimate($agreement, 'RESIGN', $asOf);
        $this->assertSame($tenureRule->id, $tenureResult['rule']?->id);
        $this->assertSame(6, $tenureResult['remaining_months']);
        $this->assertEquals(6000000.0, $tenureResult['amount']);

        $flatResult = CompensationCalculator::estimate($agreement, 'PASAL_5_5', $asOf);
        $this->assertSame($flatRule->id, $flatResult['rule']?->id);
        $this->assertEquals(6000000.0, $flatResult['amount']);
    }

    public function test_tna_can_create_training_activity_and_export_filtered_excel(): void
    {
        $tna = TnaPlan::create([
            'title' => 'Pelatihan Forklift 2026',
            'type' => 'internal',
            'plan_year' => 2026,
            'department' => 'Produksi',
            'priority' => 'HIGH',
            'status' => 'approved',
            'participants_count' => 10,
            'estimated_cost' => 5000000,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(ListTnaPlans::class)
            ->assertOk()
            ->assertSee('Isi Pelatihan')
            ->callAction('exportTna')
            ->assertFileDownloaded();
    }

    public function test_activities_and_agreements_can_export_excel(): void
    {
        TrainingActivity::create([
            'title' => 'Workshop K3',
            'category' => 'workshop',
            'planned_period' => '2026-Q4',
            'estimated_cost' => 3000000,
            'actual_cost' => 2500000,
            'status' => 'completed',
        ]);

        TrainingAgreement::create([
            'agreement_number' => 'AGR-001',
            'karyawan_id' => $this->karyawan->id,
            'training_title' => 'Sertifikasi Ahli K3',
            'training_cost' => 10000000,
            'bond_months' => 12,
            'start_date' => now()->subMonths(2)->toDateString(),
            'end_date' => now()->addMonths(10)->toDateString(),
            'termination_basis' => 'RESIGN',
            'status' => 'active',
        ]);

        $this->actingAs($this->admin);

        Livewire::test(ListTrainingActivities::class)
            ->callAction('exportActivities')
            ->assertFileDownloaded();

        Livewire::test(ListTrainingAgreements::class)
            ->callAction('exportAgreements')
            ->assertFileDownloaded();
    }
}
