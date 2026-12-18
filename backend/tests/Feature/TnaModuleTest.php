<?php

namespace Tests\Feature;

use App\Filament\Resources\TnaPlans\Pages\CreateTnaPlan;
use App\Filament\Resources\TnaPlans\Pages\ListTnaPlans;
use App\Models\Departemen;
use App\Models\TnaPlan;
use App\Models\User;
use App\Services\TnaImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class TnaModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Super Admin');
    }

    public function test_tna_pages_and_stats_widget_render_successfully(): void
    {
        TnaPlan::create([
            'title' => 'Pelatihan ISO 9001',
            'type' => 'external',
            'department' => 'QA',
            'plan_year' => 2026,
            'priority' => 'HIGH',
            'participants_count' => 10,
            'estimated_cost' => 15000000,
            'status' => 'approved',
        ]);

        $this->actingAs($this->admin)
            ->get('/admin/tna-plans')
            ->assertSuccessful()
            ->assertSee('Pelatihan ISO 9001');

        Livewire::test(\App\Filament\Resources\TnaPlans\Widgets\TnaStatsOverview::class)
            ->assertSee('Total Program TNA')
            ->assertSee('Rp 15.000.000');

        $this->actingAs($this->admin)
            ->get('/admin/tna-plans/create')
            ->assertSuccessful();
    }

    public function test_admin_can_create_tna_plan_via_livewire(): void
    {
        Departemen::create(['kode' => 'HRD', 'nama' => 'HRD', 'is_active' => true]);
        $this->actingAs($this->admin);

        Livewire::test(CreateTnaPlan::class)
            ->fillForm([
                'title' => 'Training Leadership Supervisor',
                'type' => 'internal',
                'department' => 'HRD',
                'plan_year' => 2026,
                'priority' => 'HIGH',
                'status' => 'planned',
                'participants_count' => 12,
                'estimated_cost' => 3500000,
                'training_method' => 'IHT',
                'coordinator' => 'Budi HR',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('tna_plans', [
            'title' => 'Training Leadership Supervisor',
            'type' => 'internal',
            'priority' => 'HIGH',
            'training_method' => 'IHT',
        ]);
    }

    public function test_tna_import_service_imports_template_and_skips_duplicates(): void
    {
        $service = app(TnaImportService::class);
        $spreadsheet = $service->buildTemplate();

        $tmpPath = sys_get_temp_dir() . '/tna_test_' . uniqid() . '.xlsx';
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save($tmpPath);

        try {
            $first = $service->import($tmpPath, 'template.xlsx');
            $this->assertSame(1, $first['inserted']);
            $this->assertSame(0, $first['duplicates']);
            $this->assertEmpty($first['errors']);

            $second = $service->import($tmpPath, 'template.xlsx');
            $this->assertSame(0, $second['inserted']);
            $this->assertSame(1, $second['duplicates']);
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_tna_import_service_supports_native_annual_sheet_format(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('年度内部培训计划');

        // Header rows (row 3 has >= 16 cols)
        $sheet->fromArray(array_fill(0, 16, 'Col'), null, 'A3');
        $sheet->fromArray([
            1,
            'Pelatihan Fire Fighting',
            'Tersedia',
            'Tim ERT',
            '4 Jam',
            20,
            'Feb 2026',
            'Feb 2026',
            2500000,
            'HSE',
            'Andi HSE',
            'Kesiapsiagaan darurat',
            'Praktek Lapangan',
            'Simulasi',
            'Sudah Terlaksana',
            'Berjalan lancar',
        ], null, 'A4');

        $tmpPath = sys_get_temp_dir() . '/tna_native_' . uniqid() . '.xlsx';
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save($tmpPath);

        try {
            $result = app(TnaImportService::class)->import($tmpPath, 'annual-2026.xlsx');
            $this->assertSame(1, $result['inserted']);
            $this->assertDatabaseHas('tna_plans', [
                'title' => 'Pelatihan Fire Fighting',
                'type' => 'internal',
                'department' => 'HSE',
                'status' => 'completed',
                'plan_year' => 2026,
            ]);
        } finally {
            @unlink($tmpPath);
        }
    }
}
