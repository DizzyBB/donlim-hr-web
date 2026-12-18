<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Models\Room;
use App\Models\TrainingRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarTrainingPageTest extends TestCase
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
            ['email' => 'admin_calendar_test@donlim.test'],
            [
                'name' => 'Admin Calendar Test',
                'password' => bcrypt('password123'),
            ]
        );

        if (! $this->admin->hasRole('Super Admin')) {
            $this->admin->assignRole('Super Admin');
        }

        $userKaryawan = User::factory()->create(['name' => 'Budi Santoso']);
        $this->karyawan = Karyawan::create([
            'user_id' => $userKaryawan->id,
            'nik' => 'KRY001',
            'role' => 'karyawan',
        ]);

        $this->room = Room::create([
            'name' => 'Ruang Training Utama',
            'capacity' => 30,
            'location' => 'Lantai 2 Gedung A',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_view_calendar_training_page(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/calendar-training');

        $response->assertSuccessful();
        $response->assertSee('Kalender Pelatihan & Ruangan');
        $response->assertSee('Ruang Training Utama');
        $response->assertSee('Semua Ruangan');
        $response->assertSee('Ketersediaan Sekarang');
    }

    public function test_events_endpoint_returns_json_events_with_room_meta(): void
    {
        $training = TrainingRequest::create([
            'karyawan_id' => $this->karyawan->id,
            'title' => 'Pelatihan Fire Safety',
            'kind' => 'training',
            'type' => 'internal',
            'room_id' => $this->room->id,
            'start_time' => now()->addDay()->setHour(9)->setMinute(0),
            'end_time' => now()->addDay()->setHour(11)->setMinute(0),
            'status' => 'approved',
        ]);

        $response = $this->actingAs($this->admin)->getJson(route('training.calendar.events', [
            'start' => now()->subDay()->toIso8601String(),
            'end' => now()->addDays(2)->toIso8601String(),
            'include_pending' => 1,
        ]));

        $response->assertSuccessful();
        $response->assertJsonFragment([
            'id' => $training->id,
            'title' => 'Pelatihan Fire Safety',
        ]);
    }

    public function test_admin_can_approve_training_request_from_calendar(): void
    {
        $training = TrainingRequest::create([
            'karyawan_id' => $this->karyawan->id,
            'title' => 'Training Leadership',
            'kind' => 'training',
            'type' => 'internal',
            'room_id' => $this->room->id,
            'start_time' => now()->addDays(3)->setHour(10)->setMinute(0),
            'end_time' => now()->addDays(3)->setHour(12)->setMinute(0),
            'status' => 'pending',
            'email' => 'budi@donlim.com',
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson(route('training.calendar.approve', $training));

        $response->assertSuccessful();
        $response->assertJson([
            'success' => true,
        ]);

        $training->refresh();
        $this->assertEquals('approved', $training->status);
        $this->assertEquals($this->admin->id, $training->reviewed_by);
        $this->assertNotNull($training->reviewed_at);
    }

    public function test_admin_can_reject_training_request_from_calendar(): void
    {
        $training = TrainingRequest::create([
            'karyawan_id' => $this->karyawan->id,
            'title' => 'Training Mesin Tambahan',
            'kind' => 'training',
            'type' => 'internal',
            'room_id' => $this->room->id,
            'start_time' => now()->addDays(4)->setHour(13)->setMinute(0),
            'end_time' => now()->addDays(4)->setHour(15)->setMinute(0),
            'status' => 'pending',
            'email' => 'budi@donlim.com',
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson(route('training.calendar.reject', $training), [
                'admin_note' => 'Ruangan akan dipakai pemeliharaan mesin.',
            ]);

        $response->assertSuccessful();
        $response->assertJson([
            'success' => true,
        ]);

        $training->refresh();
        $this->assertEquals('rejected', $training->status);
        $this->assertEquals('Ruangan akan dipakai pemeliharaan mesin.', $training->admin_note);
        $this->assertEquals($this->admin->id, $training->reviewed_by);
    }

    public function test_approve_prevents_room_conflict(): void
    {
        // Approved booking existing
        TrainingRequest::create([
            'karyawan_id' => $this->karyawan->id,
            'title' => 'Training QA Awal',
            'kind' => 'training',
            'type' => 'internal',
            'room_id' => $this->room->id,
            'start_time' => now()->addDays(5)->setHour(9)->setMinute(0),
            'end_time' => now()->addDays(5)->setHour(12)->setMinute(0),
            'status' => 'approved',
        ]);

        // Overlapping pending request
        $conflicting = TrainingRequest::create([
            'karyawan_id' => $this->karyawan->id,
            'title' => 'Training Bentrok',
            'kind' => 'training',
            'type' => 'internal',
            'room_id' => $this->room->id,
            'start_time' => now()->addDays(5)->setHour(10)->setMinute(0),
            'end_time' => now()->addDays(5)->setHour(11)->setMinute(0),
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson(route('training.calendar.approve', $conflicting));

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);

        $conflicting->refresh();
        $this->assertEquals('pending', $conflicting->status);
    }

    public function test_admin_can_create_training_or_room_booking_directly_from_calendar(): void
    {
        $date = now()->addDays(7)->toDateString();

        $res = $this->actingAs($this->admin)->postJson(route('training.calendar.store'), [
            'kind' => 'room',
            'title' => 'Rapat Audit ISO',
            'karyawan_id' => $this->karyawan->id,
            'room_id' => $this->room->id,
            'start_time' => "{$date} 09:00:00",
            'end_time' => "{$date} 11:00:00",
            'status' => 'approved',
        ]);

        $res->assertStatus(201)->assertJson(['success' => true]);
        $this->assertDatabaseHas('training_requests', [
            'title' => 'Rapat Audit ISO',
            'kind' => 'room',
            'room_id' => $this->room->id,
            'status' => 'approved',
        ]);

        // Bentrok di ruangan & jam yang sama harus ditolak 422
        $conflict = $this->actingAs($this->admin)->postJson(route('training.calendar.store'), [
            'kind' => 'training',
            'title' => 'Training Bentrok',
            'karyawan_id' => $this->karyawan->id,
            'room_id' => $this->room->id,
            'start_time' => "{$date} 10:00:00",
            'end_time' => "{$date} 12:00:00",
            'status' => 'approved',
        ]);

        $conflict->assertStatus(422)->assertJson(['success' => false]);
    }
}
