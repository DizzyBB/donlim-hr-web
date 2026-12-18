<?php

namespace Tests\Feature;

use App\Filament\Pages\Reports;
use App\Filament\Pages\Widgets\CertificateStatusChart;
use App\Filament\Pages\Widgets\TrainingRequestsMonthlyChart;
use App\Models\Certificate;
use App\Models\Karyawan;
use App\Models\Room;
use App\Models\TrainingRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReportsPageTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Karyawan $karyawan;
    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);

        $this->admin = User::firstOrCreate(
            ['email' => 'admin_reports_test@donlim.test'],
            [
                'name' => 'Admin Reports Test',
                'password' => bcrypt('password123'),
            ]
        );

        if (! $this->admin->hasRole('Super Admin')) {
            $this->admin->assignRole('Super Admin');
        }

        $userKaryawan = User::factory()->create(['name' => 'Siti Aminah']);
        $this->karyawan = Karyawan::create([
            'user_id' => $userKaryawan->id,
            'nik' => 'KRY900',
            'role' => 'karyawan',
        ]);

        $this->room = Room::create([
            'name' => 'Ruang Training A',
            'capacity' => 25,
            'color' => '#3b82f6',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_render_reports_page_with_widgets(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/reports');

        $response->assertStatus(200);
        $response->assertSee('Rekap Permohonan Training &amp; Ruangan', false);
        $response->assertSeeLivewire(TrainingRequestsMonthlyChart::class);
        $response->assertSeeLivewire(CertificateStatusChart::class);
    }

    public function test_reports_table_filters_by_year_month_and_exports_excel(): void
    {
        $req2026 = TrainingRequest::create([
            'karyawan_id' => $this->karyawan->id,
            'kind' => 'training',
            'title' => 'Training K3 2026',
            'room_id' => $this->room->id,
            'start_time' => '2026-12-07 09:00:00',
            'end_time' => '2026-12-07 11:00:00',
            'status' => 'approved',
        ]);

        $req2025 = TrainingRequest::create([
            'karyawan_id' => $this->karyawan->id,
            'kind' => 'room',
            'title' => 'Meeting Evaluasi 2025',
            'room_id' => $this->room->id,
            'start_time' => '2025-12-07 13:00:00',
            'end_time' => '2025-12-07 14:00:00',
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin);

        Livewire::test(Reports::class)
            ->assertCanSeeTableRecords([$req2026, $req2025])
            ->filterTable('year', '2026')
            ->assertCanSeeTableRecords([$req2026])
            ->assertCanNotSeeTableRecords([$req2025])
            ->callTableAction('exportFilteredTrainingRequests')
            ->assertFileDownloaded();
    }

    public function test_chart_widgets_render_with_data(): void
    {
        TrainingRequest::create([
            'karyawan_id' => $this->karyawan->id,
            'kind' => 'training',
            'title' => 'Pelatihan Line A',
            'room_id' => $this->room->id,
            'start_time' => '2026-06-10 09:00:00',
            'end_time' => '2026-06-10 12:00:00',
            'status' => 'approved',
        ]);

        Certificate::create([
            'karyawan_id' => $this->karyawan->id,
            'certification_type' => 'Sertifikat K3',
            'certificate_number' => 'CERT-900',
            'issued_at' => now()->subMonths(6)->toDateString(),
            'expires_at' => now()->addDays(10)->toDateString(),
            'is_renewed' => false,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(TrainingRequestsMonthlyChart::class)
            ->assertSuccessful()
            ->assertSee('Tren Training');

        Livewire::test(CertificateStatusChart::class)
            ->assertSuccessful()
            ->assertSee('Status Database Sertifikat');
    }
}
