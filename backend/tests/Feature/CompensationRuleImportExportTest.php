<?php

namespace Tests\Feature;

use App\Filament\Resources\CompensationRules\Pages\CreateCompensationRule;
use App\Filament\Resources\CompensationRules\Pages\EditCompensationRule;
use App\Filament\Resources\CompensationRules\Pages\ListCompensationRules;
use App\Models\CompensationRule;
use App\Models\TrainingAgreement;
use App\Models\User;
use App\Services\CompensationRuleImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class CompensationRuleImportExportTest extends TestCase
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

    public function test_compensation_rule_casts_are_valid_and_sync_to_training_agreement(): void
    {
        $casts = (new CompensationRule())->getCasts();
        foreach (array_keys($casts) as $key) {
            $this->assertIsString($key, 'Every cast key in CompensationRule::$casts must be a string column name.');
        }

        $agreement = TrainingAgreement::create([
            'agreement_number' => 'AGR-SYNC-01',
            'employee_name' => 'Rudi Hartono',
            'employee_nik' => 'KRY010',
            'training_title' => 'PLC Automation',
            'training_cost' => 8000000,
        ]);

        // jumlah_kompensasi dibiarkan null -> otomatis dihitung 8.000.000 x 50% = 4.000.000 & disinkronkan ke TrainingAgreement
        $rule = CompensationRule::create([
            'training_agreement_id' => $agreement->id,
            'persen_kompensasi' => 50,
            'status_pembayaran_kompensasi' => 'Cicilan',
            'cara_pembayaran' => 'Potong Gaji',
            'alasan_resign' => 'Pindah kota',
        ]);

        $this->assertEquals(4000000.0, (float) $rule->jumlah_kompensasi);

        $agreement->refresh();
        $this->assertEquals(50.0, (float) $agreement->persen_kompensasi);
        $this->assertEquals(4000000.0, (float) $agreement->jumlah_kompensasi);
        $this->assertSame('Cicilan', $agreement->status_pembayaran_kompensasi);
        $this->assertSame('Potong Gaji', $agreement->cara_pembayaran);

        // Hapus compensation rule -> ringkasan pada TrainingAgreement ikut dibersihkan
        $rule->delete();
        $agreement->refresh();
        $this->assertNull($agreement->status_pembayaran_kompensasi);
        $this->assertNull($agreement->jumlah_kompensasi);
    }

    public function test_compensation_rule_import_service_links_by_agreement_number_and_rejects_unmatched_rows(): void
    {
        $agreement = TrainingAgreement::create([
            'agreement_number' => 'AGR-2026-001',
            'employee_name' => 'Budi Santoso',
            'employee_nik' => 'KRY001',
            'training_title' => 'Pelatihan K3 Umum',
            'training_cost' => 5000000,
        ]);

        $service = app(CompensationRuleImportService::class);
        $spreadsheet = $service->buildTemplate();

        $tmpPath = sys_get_temp_dir().'/comp_rule_'.uniqid().'.xlsx';
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save($tmpPath);

        try {
            $result = $service->import($tmpPath);
            $this->assertSame(1, $result['inserted']);
            $this->assertEmpty($result['errors']);

            $this->assertDatabaseHas('compensation_rules', [
                'training_agreement_id' => $agreement->id,
                'persen_kompensasi' => 50.00,
                'jumlah_kompensasi' => 2500000.00,
                'status_pembayaran_kompensasi' => 'Belum Dibayar',
                'cara_pembayaran' => 'Potong Gaji',
                'alasan_resign' => 'Mengundurkan diri sebelum masa kontrak berakhir',
            ]);
        } finally {
            @unlink($tmpPath);
        }

        // Uji baris yang tidak cocok -> tidak masuk sebagai baris yatim, melainkan tercatat di errors
        $badSheet = new Spreadsheet();
        $badSheet->getActiveSheet()->fromArray([
            ['No', 'No Perjanjian Pelatihan', 'Nama', 'NIK', '% Kompensasi', 'Jumlah kompensasi'],
            [1, 'AGR-TIDAK-ADA', 'Orang Asing', 'KRY999', 50, 'Rp 1.500.000'],
        ], null, 'A1');

        $badPath = sys_get_temp_dir().'/comp_rule_bad_'.uniqid().'.xlsx';
        IOFactory::createWriter($badSheet, 'Xlsx')->save($badPath);

        try {
            $badResult = $service->import($badPath);
            $this->assertSame(0, $badResult['inserted']);
            $this->assertNotEmpty($badResult['errors']);
        } finally {
            @unlink($badPath);
        }
    }

    public function test_list_create_and_edit_compensation_rules_render_properly(): void
    {
        $agreement = TrainingAgreement::create([
            'agreement_number' => 'AGR-002',
            'employee_name' => 'Siti Aminah',
            'employee_nik' => 'KRY002',
            'training_title' => 'ISO 9001',
            'training_cost' => 5000000,
        ]);

        $rule = CompensationRule::create([
            'training_agreement_id' => $agreement->id,
            'persen_kompensasi' => 100,
            'jumlah_kompensasi' => 5000000,
            'status_pembayaran_kompensasi' => 'Lunas',
            'cara_pembayaran' => 'Transfer',
            'alasan_resign' => 'Pindah domisili',
        ]);

        $this->actingAs($this->admin);

        Livewire::test(ListCompensationRules::class)
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertSee('KRY002')
            ->assertActionVisible('downloadTemplate')
            ->assertActionVisible('importExcel')
            ->assertActionVisible('exportExcel')
            ->callAction('downloadTemplate')
            ->assertFileDownloaded('template-aturan-kompensasi.xlsx')
            ->callAction('exportExcel')
            ->assertFileDownloaded();

        Livewire::test(CreateCompensationRule::class)->assertOk();
        Livewire::test(EditCompensationRule::class, ['record' => $rule->getRouteKey()])->assertOk();
    }
}
