<?php

namespace Tests\Feature;

use App\Filament\Resources\Certificates\CertificateResource;
use App\Filament\Resources\Certificates\Pages\ListCertificates;
use App\Models\Certificate;
use App\Models\Karyawan;
use App\Models\User;
use App\Services\CertificateImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class CertificateModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Karyawan $karyawan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Super Admin');

        $empUser = User::factory()->create(['name' => 'Ahmad Fauzi']);
        $this->karyawan = Karyawan::create([
            'user_id' => $empUser->id,
            'nik' => 'KRY001',
            'role' => 'karyawan',
        ]);
    }

    public function test_certificate_reminder_categories_follow_jakarta_calendar(): void
    {
        $today = now('Asia/Jakarta')->startOfDay();

        $expired = Certificate::create([
            'karyawan_id' => $this->karyawan->id,
            'certification_type' => 'Expired Cert',
            'expires_at' => $today->copy()->subDay(),
        ]);
        $dueToday = Certificate::create([
            'karyawan_id' => $this->karyawan->id,
            'certification_type' => 'Due Today Cert',
            'expires_at' => $today->copy(),
        ]);
        $h60 = Certificate::create([
            'karyawan_id' => $this->karyawan->id,
            'certification_type' => 'H60 Cert',
            'expires_at' => $today->copy()->addDays(45),
        ]);
        $h90 = Certificate::create([
            'karyawan_id' => $this->karyawan->id,
            'certification_type' => 'H90 Cert',
            'expires_at' => $today->copy()->addDays(75),
        ]);

        $this->assertSame('Expired', $expired->reminderCategory());
        $this->assertSame('H-30', $dueToday->reminderCategory());
        $this->assertSame('H-60', $h60->reminderCategory());
        $this->assertSame('H-90', $h90->reminderCategory());
        $this->assertSame('2', CertificateResource::getNavigationBadge());
        $this->assertSame('danger', CertificateResource::getNavigationBadgeColor());
    }

    public function test_list_certificates_table_does_not_expose_removed_generate_or_renew_actions(): void
    {
        $cert = Certificate::create([
            'karyawan_id' => $this->karyawan->id,
            'certification_type' => 'Forklift Operator',
            'certificate_number' => 'FL-2023',
            'issuer' => 'Kemnaker RI',
            'expires_at' => now('Asia/Jakarta')->addDays(10),
            'is_renewed' => false,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(ListCertificates::class)
            ->assertCanSeeTableRecords([$cert])
            ->assertTableActionDoesNotExist('generatePdf')
            ->assertTableActionDoesNotExist('renew');
    }

    public function test_certificate_import_service_imports_by_nik_and_skips_duplicates(): void
    {
        $service = app(CertificateImportService::class);
        $spreadsheet = $service->buildTemplate();

        $tmpPath = sys_get_temp_dir() . '/cert_test_' . uniqid() . '.xlsx';
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save($tmpPath);

        try {
            $first = $service->import($tmpPath, 'certs.xlsx');
            $this->assertSame(1, $first['inserted']);
            $this->assertSame(0, $first['duplicates']);
            $this->assertEmpty($first['errors']);

            $this->assertDatabaseHas('certificates', [
                'karyawan_id' => $this->karyawan->id,
                'certification_type' => 'Ahli K3 Umum',
                'license_name' => 'SIO K3',
                'certificate_number' => 'CERT-K3-2026-01',
                'ownership_type' => 'perusahaan',
                'issuer' => 'Kemnaker RI',
                'license_number' => 'LIC-K3-001',
            ]);

            $second = $service->import($tmpPath, 'certs.xlsx');
            $this->assertSame(0, $second['inserted']);
            $this->assertSame(1, $second['duplicates']);
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_certificate_pages_render_successfully(): void
    {
        $this->actingAs($this->admin)->get('/admin/certificates')->assertSuccessful();
        $this->actingAs($this->admin)->get('/admin/certificates/create')->assertSuccessful();
        $this->actingAs($this->admin)->get('/admin/certificate-templates')->assertSuccessful();

        Livewire::test(\App\Filament\Resources\Certificates\Widgets\CertificateReminderStatsOverview::class)
            ->assertSee('Expired')
            ->assertSee('H-30')
            ->assertSee('H-60')
            ->assertSee('H-90');
    }

    public function test_list_certificates_renders_import_and_export_excel_actions(): void
    {
        Certificate::create([
            'karyawan_id' => $this->karyawan->id,
            'certification_type' => 'K3 Listrik',
            'license_name' => 'Lisensi K3',
            'certificate_number' => 'CERT-EL-01',
            'ownership_type' => 'perusahaan',
            'issuer' => 'PT Donlim',
            'issued_at' => now('Asia/Jakarta')->toDateString(),
            'expires_at' => now('Asia/Jakarta')->addYear()->toDateString(),
        ]);

        $this->actingAs($this->admin);

        Livewire::test(ListCertificates::class)
            ->assertOk()
            ->assertActionVisible('downloadTemplate')
            ->assertActionVisible('importExcel')
            ->assertActionVisible('exportExcel')
            ->callAction('downloadTemplate')
            ->assertFileDownloaded('template-sertifikat-lisensi.xlsx')
            ->callAction('exportExcel')
            ->assertFileDownloaded();
    }

    public function test_certificate_import_inserts_directly_without_requiring_karyawan_match(): void
    {
        $service = app(CertificateImportService::class);
        $spreadsheet = $service->buildTemplate();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            2,
            'Budi Langsung',
            'UNMATCHED-001',
            'Produksi',
            'Leader',
            'K3 Umum',
            'SIO',
            'CERT-DIRECT-01',
            '✓',
            '',
            '2026-02-01',
            '2029-02-01',
            'PT Donlim',
            '',
            'LIC-DIR-01',
            '2026-02-01',
            '2029-02-01',
            '2029-02-02',
            '2032-02-01',
        ], null, 'A4');

        $tmpPath = sys_get_temp_dir() . '/cert_direct_' . uniqid() . '.xlsx';
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save($tmpPath);

        try {
            $result = $service->import($tmpPath, 'direct.xlsx');
            $this->assertSame(2, $result['inserted']);
            $this->assertEmpty($result['errors']);
            $this->assertDatabaseHas('certificates', [
                'karyawan_id' => null,
                'employee_nik' => 'UNMATCHED-001',
                'employee_name' => 'Budi Langsung',
                'employee_departemen' => 'Produksi',
                'employee_posisi' => 'Leader',
                'certification_type' => 'K3 Umum',
                'certificate_number' => 'CERT-DIRECT-01',
            ]);
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_effective_expiry_uses_renewed_until_and_license_expires_and_roundtrip_export_handles_dashes(): void
    {
        $today = now('Asia/Jakarta')->startOfDay();

        // Sertifikat awal sudah lewat, tapi Masa Berlaku Setelah (renewed_until_at) masih 2 tahun lagi -> Aktif (bukan Expired)
        $extended = Certificate::create([
            'employee_name' => 'Dina Perpanjang',
            'certification_type' => 'Sertifikat K3',
            'expires_at' => $today->copy()->subMonths(2),
            'renewed_from_at' => $today->copy()->subDays(5),
            'renewed_until_at' => $today->copy()->addYears(2),
            'is_renewed' => false,
        ]);

        // Sertifikat tanpa expires_at tapi punya license_expires_at sudah lewat -> Expired
        $licenseExpired = Certificate::create([
            'employee_name' => 'Eko Lisensi',
            'certification_type' => 'SIO Forklift',
            'expires_at' => null,
            'license_expires_at' => $today->copy()->subDays(3),
            'is_renewed' => false,
        ]);

        $this->assertSame(__('Aktif'), $extended->reminderCategory());
        $this->assertSame('Expired', $licenseExpired->reminderCategory());
        $this->assertSame('1', CertificateResource::getNavigationBadge());
        $this->assertSame('danger', CertificateResource::getNavigationBadgeColor());

        // Uji policy deleteAny & halaman EditCertificate
        $this->assertTrue($this->admin->can('deleteAny', Certificate::class));
        $this->actingAs($this->admin);
        Livewire::test(\App\Filament\Resources\Certificates\Pages\EditCertificate::class, ['record' => $extended->getRouteKey()])
            ->assertOk();

        // Uji export -> re-import dengan placeholder '-' tidak menghasilkan error atau string '-'
        $service = app(CertificateImportService::class);
        $exported = $service->buildExport(collect([$licenseExpired]));
        $tmpPath = sys_get_temp_dir().'/cert_roundtrip_'.uniqid().'.xlsx';
        IOFactory::createWriter($exported, 'Xlsx')->save($tmpPath);

        try {
            $licenseExpired->delete();
            $reimport = $service->import($tmpPath, 'roundtrip.xlsx');
            $this->assertSame(1, $reimport['inserted']);
            $this->assertEmpty($reimport['errors']);

            $restored = Certificate::where('employee_name', 'Eko Lisensi')->firstOrFail();
            $this->assertNull($restored->certificate_number);
            $this->assertNull($restored->issuer);
            $this->assertNull($restored->mutasi);
            $this->assertNull($restored->expires_at);
            $this->assertSame($today->copy()->subDays(3)->toDateString(), $restored->license_expires_at?->toDateString());
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_dashboard_expiring_certificates_widget_and_bell_notification_work_end_to_end(): void
    {
        $today = now('Asia/Jakarta')->startOfDay();

        $expiredCert = Certificate::create([
            'employee_name' => 'Andi Expired',
            'employee_nik' => 'KRY-EXP',
            'employee_departemen' => 'Produksi',
            'certification_type' => 'Ahli K3 Umum',
            'expires_at' => $today->copy()->subDays(5),
            'is_renewed' => false,
        ]);

        $h30Cert = Certificate::create([
            'employee_name' => 'Budi H30',
            'employee_nik' => 'KRY-H30',
            'employee_departemen' => 'QC',
            'certification_type' => 'SIO Forklift',
            'expires_at' => $today->copy()->addDays(12),
            'is_renewed' => false,
        ]);

        $safeCert = Certificate::create([
            'employee_name' => 'Citra Aman',
            'employee_nik' => 'KRY-SAFE',
            'certification_type' => 'ISO 9001',
            'expires_at' => $today->copy()->addYears(2),
            'is_renewed' => false,
        ]);

        // User tanpa permission widget tidak dapat melihat widget
        $noPermUser = User::factory()->create();
        $this->actingAs($noPermUser);
        $this->assertFalse(\App\Filament\Widgets\ExpiringCertificatesWidget::canView());

        // Super Admin melihat Dashboard, kartu Pengingat Sertifikat, dan tabel pengingat
        $this->actingAs($this->admin);
        $this->assertTrue(\App\Filament\Widgets\ExpiringCertificatesWidget::canView());
        $this->get('/admin')->assertOk();

        Livewire::test(\App\Filament\Widgets\StatsOverview::class)
            ->assertOk()
            ->assertSee('Pengingat Sertifikat');

        Livewire::test(\App\Filament\Widgets\ExpiringCertificatesWidget::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$expiredCert, $h30Cert])
            ->assertCanNotSeeTableRecords([$safeCert])
            ->callTableAction('quickRenew', $expiredCert, data: [
                'renewed_from_at' => $today->toDateString(),
                'renewed_until_at' => $today->copy()->addYears(3)->toDateString(),
                'is_renewed' => false,
                'renewal_notes' => 'Diperpanjang dari Dashboard',
            ])
            ->assertCanNotSeeTableRecords([$expiredCert]);

        $expiredCert->refresh();
        $this->assertSame($today->copy()->addYears(3)->toDateString(), $expiredCert->renewed_until_at?->toDateString());

        // Jalankan command harian -> mengirim notifikasi lonceng ke admin
        $this->artisan('hr:check-expiring-certificates')->assertSuccessful();
        $this->assertGreaterThan(0, $this->admin->notifications()->count());
    }

    public function test_certificate_supports_multiple_attachments_and_legacy_single_path(): void
    {
        $multi = Certificate::create([
            'employee_name' => 'Fajar Multi',
            'certification_type' => 'Ahli K3 & SIO',
            'file_path' => [
                'certificates/sertifikat-k3.pdf',
                'certificates/lisensi-sio.png',
            ],
        ]);

        $multi->refresh();
        $this->assertSame([
            'certificates/sertifikat-k3.pdf',
            'certificates/lisensi-sio.png',
        ], $multi->attachmentPaths());

        // Kompatibel juga jika nilai disimpan sebagai single string
        $single = Certificate::create([
            'employee_name' => 'Gita Single',
            'certification_type' => 'ISO 9001',
            'file_path' => 'certificates/iso-9001.pdf',
        ]);

        $single->refresh();
        $this->assertSame(['certificates/iso-9001.pdf'], $single->attachmentPaths());

        $this->actingAs($this->admin);
        Livewire::test(ListCertificates::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$multi, $single]);
    }
}
