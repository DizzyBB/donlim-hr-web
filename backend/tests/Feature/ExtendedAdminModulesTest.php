<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Karyawan;
use App\Models\User;
use Filament\Auth\Pages\EditProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ExtendedAdminModulesTest extends TestCase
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

    public function test_all_new_admin_module_pages_load_successfully(): void
    {
        $urls = [
            '/admin/tna-plans',
            '/admin/training-agreements',
            '/admin/compensation-rules',
            '/admin/training-activities',
            '/admin/certificates',
            '/admin/certificate-templates',
            '/admin/career-records',
            '/admin/internal-documents',
            '/admin/audit-logs',
            '/admin/reports',
            '/admin/profile',
        ];

        foreach ($urls as $url) {
            $response = $this->actingAs($this->admin)->get($url);
            $response->assertSuccessful();
        }
    }

    public function test_certificate_reminders_displays_expiring_certificates(): void
    {
        $user = User::factory()->create(['name' => 'Siti Aminah']);
        $karyawan = Karyawan::create([
            'user_id' => $user->id,
            'nik' => 'KRY9988',
            'role' => 'karyawan',
        ]);

        Certificate::create([
            'karyawan_id' => $karyawan->id,
            'certification_type' => 'Ahli K3 Umum',
            'certificate_number' => 'CERT-K3-001',
            'expires_at' => now()->addDays(10),
            'is_renewed' => false,
        ]);

        $response = $this->actingAs($this->admin)->get('/admin/certificates');

        $response->assertSuccessful();
        $response->assertSee('Ahli K3 Umum');
        $response->assertSee('Siti Aminah');
        $response->assertSee('H-30');
    }

    public function test_filament_profile_page_can_update_profile_and_password(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(EditProfile::class)
            ->fillForm([
                'name' => 'Admin Updated',
                'email' => $this->admin->email,
                'currentPassword' => 'password',
                'password' => 'newpassword123',
                'passwordConfirmation' => 'newpassword123',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->admin->refresh();
        $this->assertSame('Admin Updated', $this->admin->name);
        $this->assertTrue(Hash::check('newpassword123', $this->admin->password));
    }

    public function test_reports_page_and_stats_widget_render_cleanly(): void
    {
        $this->actingAs($this->admin);

        $this->get('/admin/reports')
            ->assertSuccessful()
            ->assertSee('Rekap Permohonan Training');

        Livewire::test(\App\Filament\Pages\Widgets\ReportsStatsOverview::class)
            ->assertSee('Total Karyawan')
            ->assertSee('Program TNA')
            ->assertSee('Database Sertifikat')
            ->assertSee('Hasil Ujian CBT');
    }

    public function test_spatie_activitylog_records_changes_and_renders_on_audit_trail(): void
    {
        $this->actingAs($this->admin);

        $plan = \App\Models\TnaPlan::create([
            'title' => 'Audit Test Training',
            'type' => 'internal',
            'status' => 'planned',
        ]);

        $plan->update(['status' => 'approved']);

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'TnaPlan',
            'event' => 'created',
            'subject_id' => $plan->id,
            'causer_id' => $this->admin->id,
        ]);

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'TnaPlan',
            'event' => 'updated',
            'subject_id' => $plan->id,
            'causer_id' => $this->admin->id,
        ]);

        $this->get('/admin/audit-logs')
            ->assertSuccessful()
            ->assertSee('TnaPlan')
            ->assertSee('Audit Test Training')
            ->assertSee('status: planned → approved')
            ->assertSee('Ekspor Excel')
            ->assertSee($this->admin->name);

        $activity = \Spatie\Activitylog\Models\Activity::where('log_name', 'TnaPlan')->latest()->first();
        Livewire::test(\App\Filament\Resources\AuditLogs\Pages\ListAuditLogs::class)
            ->mountTableAction('detail', $activity)
            ->assertSuccessful();

        event(new \Illuminate\Auth\Events\Login('web', $this->admin, false));
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'Auth',
            'event' => 'login',
            'causer_id' => $this->admin->id,
        ]);
    }

    public function test_posisi_master_data_resource_works_properly(): void
    {
        $this->actingAs($this->admin);

        $this->get('/admin/posisis')->assertSuccessful();
        $this->get('/admin/posisis/create')->assertSuccessful();

        Livewire::test(\App\Filament\Resources\Posisis\Pages\CreatePosisi::class)
            ->fillForm([
                'nama' => 'Supervisor Produksi',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('posisis', [
            'nama' => 'Supervisor Produksi',
        ]);

        $this->get('/admin/posisis')
            ->assertSuccessful()
            ->assertSee('Supervisor Produksi');
    }
}
