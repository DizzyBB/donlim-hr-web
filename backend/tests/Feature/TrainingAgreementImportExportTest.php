<?php

namespace Tests\Feature;

use App\Filament\Resources\TrainingAgreements\Pages\CreateTrainingAgreement;
use App\Filament\Resources\TrainingAgreements\Pages\EditTrainingAgreement;
use App\Filament\Resources\TrainingAgreements\Pages\ListTrainingAgreements;
use App\Models\CompensationRule;
use App\Models\Departemen;
use App\Models\Karyawan;
use App\Models\TrainingAgreement;
use App\Models\User;
use App\Services\TrainingAgreementImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class TrainingAgreementImportExportTest extends TestCase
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

    public function test_training_agreement_import_service_imports_template_rows_and_syncs_compensation(): void
    {
        $service = app(TrainingAgreementImportService::class);
        $spreadsheet = $service->buildTemplate();

        $tmpPath = sys_get_temp_dir().'/agreement_'.uniqid().'.xlsx';
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save($tmpPath);

        try {
            $result = $service->import($tmpPath);
            $this->assertSame(1, $result['inserted']);
            $this->assertEmpty($result['errors']);

            $agreement = TrainingAgreement::where('agreement_number', 'AGR-2026-001')->firstOrFail();
            $this->assertSame('Budi Santoso', $agreement->employee_name);
            $this->assertSame('KRY001', $agreement->employee_nik);
            $this->assertSame('Produksi', $agreement->departemen);
            $this->assertSame('Operator', $agreement->posisi);
            $this->assertSame('Pelatihan K3 Umum', $agreement->training_title);
            $this->assertSame('Belum Dibayar', $agreement->status_pembayaran_kompensasi);
            $this->assertSame('Potong Gaji', $agreement->cara_pembayaran);

            $this->assertDatabaseHas('compensation_rules', [
                'training_agreement_id' => $agreement->id,
                'persen_kompensasi' => 50.00,
                'jumlah_kompensasi' => 2500000.00,
                'status_pembayaran_kompensasi' => 'Belum Dibayar',
            ]);
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_decimal_parser_and_duration_helper_handle_indonesian_formats(): void
    {
        $this->assertSame('2500000.00', TrainingAgreementImportService::parseDecimal('Rp 2.500.000'));
        $this->assertSame('2500000.50', TrainingAgreementImportService::parseDecimal('2.500.000,50'));
        $this->assertSame('2500000.00', TrainingAgreementImportService::parseDecimal('2,500,000'));
        $this->assertSame('12.50', TrainingAgreementImportService::parseDecimal('12,5%'));
        $this->assertSame('5000000.00', TrainingAgreementImportService::parseDecimal(5000000));

        $this->assertSame('12 Bulan', TrainingAgreement::formatDurationBetween('2026-01-10', '2027-01-10'));
        $this->assertSame('1 Tahun 2 Bulan', TrainingAgreement::formatDurationBetween('2026-01-01', '2027-03-01'));
        $this->assertSame('15 Hari', TrainingAgreement::formatDurationBetween('2026-01-01', '2026-01-16'));
    }

    public function test_list_create_and_edit_training_agreements_render_properly(): void
    {
        $dept = Departemen::firstOrCreate(['nama' => 'Produksi']);
        $empUser = User::factory()->create(['name' => 'Siti Aminah']);
        Karyawan::create([
            'user_id' => $empUser->id,
            'nik' => 'KRY002',
            'posisi' => 'Operator',
            'departemen_id' => $dept->id,
        ]);

        $agreement = TrainingAgreement::create([
            'agreement_number' => 'AGR-002',
            'employee_name' => 'Siti Aminah',
            'training_title' => 'ISO 9001',
            'training_cost' => 3000000,
        ]);

        CompensationRule::create([
            'training_agreement_id' => $agreement->id,
            'persen_kompensasi' => 50,
            'status_pembayaran_kompensasi' => 'Lunas',
            'cara_pembayaran' => 'Transfer',
        ]);

        $this->actingAs($this->admin);

        Livewire::test(ListTrainingAgreements::class)
            ->assertOk()
            ->assertActionVisible('downloadTemplate')
            ->assertActionVisible('importExcel')
            ->assertActionVisible('exportAgreements')
            ->callAction('downloadTemplate')
            ->assertFileDownloaded('template-perjanjian-pelatihan.xlsx')
            ->callAction('exportAgreements')
            ->assertFileDownloaded();

        Livewire::test(CreateTrainingAgreement::class)->assertOk();
        Livewire::test(EditTrainingAgreement::class, ['record' => $agreement->getRouteKey()])->assertOk();
    }
}
