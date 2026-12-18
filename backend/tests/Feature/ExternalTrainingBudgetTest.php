<?php

namespace Tests\Feature;

use App\Livewire\Karyawan\PengajuanTraining;
use App\Models\Karyawan;
use App\Models\Room;
use App\Models\TrainingRequest;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ExternalTrainingBudgetTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Karyawan $karyawan;

    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Super Admin');

        $empUser = User::factory()->create(['name' => 'Rina Pemohon', 'email' => 'rina@donlim.com']);
        $this->karyawan = Karyawan::create([
            'user_id' => $empUser->id,
            'nik' => 'KRY-TRN-01',
            'role' => 'karyawan',
        ]);

        $this->room = Room::create([
            'name' => 'Ruang Training A',
            'capacity' => 30,
            'is_active' => true,
        ]);
    }

    public function test_public_request_training_tab_requires_estimated_budget_for_external_type(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('trainingBudgetWrapper', false)
            ->assertSee('Estimasi Anggaran');

        $start = now()->addDays(2)->setTime(9, 0)->format('Y-m-d\TH:i');
        $end = now()->addDays(2)->setTime(12, 0)->format('Y-m-d\TH:i');

        // Eksternal tanpa estimasi anggaran -> ditolak
        $this->post(route('public.training.store'), [
            'nik' => $this->karyawan->nik,
            'email' => 'rina@donlim.com',
            'title' => 'Workshop ISO 45001 Eksternal',
            'type' => 'external',
            'reason' => 'Kebutuhan audit keselamatan kerja',
            'objective' => 'Sertifikasi auditor internal',
            'start_time' => $start,
            'end_time' => $end,
        ])->assertSessionHasErrors(['estimated_budget'], errorBag: 'training');

        // Eksternal dengan estimasi anggaran format nominal Indonesia ('7.500.000') -> tersimpan 7500000.00
        $this->post(route('public.training.store'), [
            'nik' => $this->karyawan->nik,
            'email' => 'rina@donlim.com',
            'title' => 'Workshop ISO 45001 Eksternal',
            'type' => 'external',
            'estimated_budget' => '7.500.000',
            'reason' => 'Kebutuhan audit keselamatan kerja',
            'objective' => 'Sertifikasi auditor internal',
            'start_time' => $start,
            'end_time' => $end,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('training_requests', [
            'title' => 'Workshop ISO 45001 Eksternal',
            'type' => 'external',
            'estimated_budget' => 7500000.00,
        ]);

        // Internal tanpa estimasi anggaran -> tersimpan dengan estimated_budget null
        $this->post(route('public.training.store'), [
            'nik' => $this->karyawan->nik,
            'email' => 'rina@donlim.com',
            'title' => 'Sosialisasi 5S Internal',
            'type' => 'internal',
            'room_id' => $this->room->id,
            'reason' => 'Standarisasi area kerja',
            'objective' => 'Peningkatan kerapian produksi',
            'start_time' => $start,
            'end_time' => $end,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('training_requests', [
            'title' => 'Sosialisasi 5S Internal',
            'type' => 'internal',
            'estimated_budget' => null,
        ]);
    }

    public function test_karyawan_portal_and_admin_panel_support_external_estimated_budget(): void
    {
        $this->actingAs($this->karyawan, 'karyawan');

        $start = now()->addDays(3)->setTime(9, 0)->format('Y-m-d\TH:i');
        $end = now()->addDays(3)->setTime(15, 0)->format('Y-m-d\TH:i');

        Livewire::test(PengajuanTraining::class)
            ->call('bukaModal')
            ->set('kind', 'training')
            ->set('type', 'external')
            ->assertSee('Estimasi Anggaran')
            ->set('title', 'Training PLC Vendor Luar')
            ->set('email', 'rina@donlim.com')
            ->set('estimated_budget', '4.500.000')
            ->set('start_time', $start)
            ->set('end_time', $end)
            ->set('reason', 'Upgrade skill maintenance mesin otomatis')
            ->set('objective', 'Mampu troubleshooting PLC secara mandiri')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('training_requests', [
            'title' => 'Training PLC Vendor Luar',
            'type' => 'external',
            'estimated_budget' => 4500000.00,
        ]);

        \Illuminate\Support\Facades\Auth::guard('karyawan')->logout();
        $this->actingAs($this->admin, 'web');
        $this->get('/admin/training-requests')->assertOk()->assertSee('Estimasi Anggaran');
        $this->get('/admin/training-requests/create')->assertOk();
    }
}
