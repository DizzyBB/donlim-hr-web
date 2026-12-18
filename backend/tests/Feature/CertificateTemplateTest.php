<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\Karyawan;
use App\Models\User;
use App\Services\CertificateGeneratorService;
use App\Support\PermissionDefinition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CertificateTemplateTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        foreach (PermissionDefinition::allPermissionNames() as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }
        $role->syncPermissions(PermissionDefinition::allPermissionNames());

        $this->admin = User::factory()->create();
        $this->admin->assignRole($role);
    }

    public function test_admin_can_open_react_certificate_template_builder_and_save_template(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)
            ->get('/admin/certificate-templates/create')
            ->assertOk()
            ->assertSee('certificate-builder-root')
            ->assertSee('certificate-builder-props');

        $layout = CertificateTemplate::defaultLayout();
        $layout[0]['x'] = 48;
        $layout[0]['y'] = 42;
        $layout[0]['color'] = '#FFFFFF';

        $res = $this->actingAs($this->admin)->post('/admin/certificate-templates-builder', [
            'name' => 'Tema K3 Merah',
            'description' => 'Template sertifikat keselamatan kerja',
            'orientation' => 'landscape',
            'is_active' => '1',
            'layout_config' => json_encode($layout),
            'background' => UploadedFile::fake()->image('tema-k3.png', 1200, 848),
        ]);

        $res->assertStatus(201);
        $template = CertificateTemplate::first();
        $this->assertNotNull($template);
        $this->assertSame('Tema K3 Merah', $template->name);
        $this->assertSame(48, $template->layout_config[0]['x']);
        $this->assertTrue(Storage::disk('public')->exists($template->background_path));

        $this->actingAs($this->admin)
            ->get("/admin/certificate-templates/{$template->id}/edit")
            ->assertOk()
            ->assertSee('Tema K3 Merah');
    }

    public function test_certificate_generator_service_creates_pdf_and_saves_file_path(): void
    {
        Storage::fake('public');

        $bg = UploadedFile::fake()->image('bg.png', 1200, 848)->store('certificate-templates', 'public');
        $template = CertificateTemplate::create([
            'name' => 'Tema Biru Corporate',
            'background_path' => $bg,
            'orientation' => 'landscape',
            'layout_config' => CertificateTemplate::defaultLayout(),
            'is_active' => true,
        ]);

        $empUser = User::factory()->create(['name' => 'Budi Santoso']);
        $karyawan = Karyawan::create([
            'user_id' => $empUser->id,
            'nik' => 'KRY001',
            'role' => 'karyawan',
        ]);

        $cert = Certificate::create([
            'karyawan_id' => $karyawan->id,
            'certification_type' => 'Ahli K3 Umum',
            'certificate_number' => 'CERT-2026-001',
            'issuer' => 'PT Donlim Technology Indonesia',
            'issued_at' => now(),
        ]);

        $service = app(CertificateGeneratorService::class);
        $storedPath = $service->generateAndSave($cert, $template);

        $this->assertTrue(Storage::disk('public')->exists($storedPath));
        $cert->refresh();
        $this->assertSame($template->id, $cert->certificate_template_id);
        $this->assertSame($storedPath, $cert->file_path);

        $zipPath = $service->generateBulkZip(collect([$cert]), $template);
        $this->assertFileExists($zipPath);
        @unlink($zipPath);
    }
}
