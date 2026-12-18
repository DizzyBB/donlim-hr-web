<?php

namespace Tests\Feature;

use App\Livewire\Karyawan\PengajuanTraining;
use App\Models\Departemen;
use App\Models\Karyawan;
use App\Models\Room;
use App\Models\TrainingRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class KaryawanTrainingTest extends TestCase
{
    protected Karyawan $karyawan;
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $departemen = Departemen::firstOrCreate(
            ['nama' => 'Training Testing Dept'],
            ['kode' => 'TRN-' . Str::random(4)]
        );

        $this->user = User::factory()->create([
            'email' => 'karyawan_test_' . Str::random(5) . '@donlim.com',
        ]);

        $this->karyawan = Karyawan::create([
            'user_id' => $this->user->id,
            'nik' => 'KRY' . rand(100000, 999999),
            'posisi' => 'Staff Specialist',
            'departemen_id' => $departemen->id,
            'role' => 'karyawan',
        ]);
    }

    public function test_karyawan_can_access_training_page(): void
    {
        $response = $this->actingAs($this->karyawan, 'karyawan')->get(route('karyawan.training.index'));

        $response->assertStatus(200);
        $response->assertSee('Pengajuan Pelatihan & Ruangan');
    }

    public function test_karyawan_sees_their_training_requests_and_status_counts(): void
    {
        TrainingRequest::create([
            'karyawan_id' => $this->karyawan->id,
            'title' => 'Pelatihan SOP Keselamatan Kerja',
            'email' => $this->karyawan->email,
            'kind' => 'training',
            'type' => 'internal',
            'start_time' => Carbon::now()->addDays(2),
            'end_time' => Carbon::now()->addDays(2)->addHours(3),
            'reason' => 'Meningkatkan kesadaran K3 di pabrik',
            'objective' => 'Nol kecelakaan kerja',
            'status' => TrainingRequest::STATUS_PENDING,
        ]);

        TrainingRequest::create([
            'karyawan_id' => $this->karyawan->id,
            'title' => 'Sertifikasi ISO 9001',
            'email' => $this->karyawan->email,
            'kind' => 'training',
            'type' => 'external',
            'start_time' => Carbon::now()->addDays(5),
            'end_time' => Carbon::now()->addDays(5)->addHours(4),
            'reason' => 'Audit standar mutu internasional',
            'objective' => 'Lulus audit mutu',
            'status' => TrainingRequest::STATUS_APPROVED,
        ]);

        Livewire::actingAs($this->karyawan, 'karyawan')
            ->test(PengajuanTraining::class)
            ->assertSee('Pelatihan SOP Keselamatan Kerja')
            ->assertSee('Sertifikasi ISO 9001')
            ->assertViewHas('counts', function ($counts) {
                return $counts['all'] === 2 && $counts['pending'] === 1 && $counts['approved'] === 1;
            });
    }

    public function test_filter_by_status_and_search_works(): void
    {
        TrainingRequest::create([
            'karyawan_id' => $this->karyawan->id,
            'title' => 'Training Mesin CNC Khusus',
            'email' => $this->karyawan->email,
            'kind' => 'training',
            'type' => 'internal',
            'start_time' => Carbon::now()->addDays(3),
            'end_time' => Carbon::now()->addDays(3)->addHours(2),
            'reason' => 'Perawatan mesin produksi baru',
            'objective' => 'Mampu mengoperasikan mesin CNC',
            'status' => TrainingRequest::STATUS_PENDING,
        ]);

        TrainingRequest::create([
            'karyawan_id' => $this->karyawan->id,
            'title' => 'Workshop Leadership Manajerial',
            'email' => $this->karyawan->email,
            'kind' => 'training',
            'type' => 'external',
            'start_time' => Carbon::now()->addDays(7),
            'end_time' => Carbon::now()->addDays(7)->addHours(5),
            'reason' => 'Pengembangan kemampuan kepemimpinan',
            'objective' => 'Memimpin tim dengan efektif',
            'status' => TrainingRequest::STATUS_APPROVED,
        ]);

        Livewire::actingAs($this->karyawan, 'karyawan')
            ->test(PengajuanTraining::class)
            ->set('filterStatus', 'approved')
            ->assertSee('Workshop Leadership Manajerial')
            ->assertDontSee('Training Mesin CNC Khusus')
            ->set('filterStatus', '')
            ->set('search', 'CNC')
            ->assertSee('Training Mesin CNC Khusus')
            ->assertDontSee('Workshop Leadership Manajerial');
    }

    public function test_karyawan_can_create_new_training_request(): void
    {
        $room = Room::create([
            'name' => 'Ruang Training A ' . Str::random(3),
            'capacity' => 30,
            'is_active' => true,
        ]);

        $start = Carbon::now()->addDays(2)->format('Y-m-d\TH:i');
        $end = Carbon::now()->addDays(2)->addHours(2)->format('Y-m-d\TH:i');

        Livewire::actingAs($this->karyawan, 'karyawan')
            ->test(PengajuanTraining::class)
            ->call('bukaModal')
            ->assertSet('modalOpen', true)
            ->set('title', 'Pelatihan 5S dan Kaizen')
            ->set('kind', 'training')
            ->set('type', 'internal')
            ->set('room_id', $room->id)
            ->set('start_time', $start)
            ->set('end_time', $end)
            ->set('reason', 'Peningkatan efisiensi kerja di area perakitan')
            ->set('objective', 'Mengurangi pemborosan waktu dan material')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertSet('modalOpen', false);

        $this->assertDatabaseHas('training_requests', [
            'karyawan_id' => $this->karyawan->id,
            'title' => 'Pelatihan 5S dan Kaizen',
            'room_id' => $room->id,
            'status' => TrainingRequest::STATUS_PENDING,
        ]);
    }

    public function test_conflict_detection_prevents_double_booking_same_room(): void
    {
        $room = Room::create([
            'name' => 'Ruang Rapat Utama ' . Str::random(3),
            'capacity' => 25,
            'is_active' => true,
        ]);

        $start = Carbon::now()->addDays(4)->setTime(10, 0);
        $end = Carbon::now()->addDays(4)->setTime(12, 0);

        // Pre-existing approved booking
        TrainingRequest::create([
            'karyawan_id' => $this->karyawan->id,
            'title' => 'Rapat Koordinasi Vendor',
            'email' => $this->karyawan->email,
            'kind' => 'room',
            'type' => 'internal',
            'room_id' => $room->id,
            'start_time' => $start,
            'end_time' => $end,
            'reason' => 'Koordinasi awal',
            'objective' => 'Kesepakatan jadwal',
            'status' => TrainingRequest::STATUS_APPROVED,
        ]);

        // Attempt overlapping request (11:00 - 13:00)
        Livewire::actingAs($this->karyawan, 'karyawan')
            ->test(PengajuanTraining::class)
            ->call('bukaModal')
            ->set('title', 'Pelatihan Internal Lanjutan')
            ->set('room_id', $room->id)
            ->set('start_time', $start->copy()->addHour()->format('Y-m-d\TH:i'))
            ->set('end_time', $end->copy()->addHour()->format('Y-m-d\TH:i'))
            ->set('reason', 'Lanjutan materi kemarin')
            ->set('objective', 'Pemahaman mendalam')
            ->call('simpan')
            ->assertHasErrors(['room_id']);
    }

    public function test_karyawan_can_view_detail_modal(): void
    {
        $reviewer = User::factory()->create(['name' => 'HR Manager']);

        $request = TrainingRequest::create([
            'karyawan_id' => $this->karyawan->id,
            'title' => 'Pelatihan Bahasa Mandarin Teknis',
            'email' => $this->karyawan->email,
            'kind' => 'training',
            'type' => 'internal',
            'start_time' => Carbon::now()->addDays(6),
            'end_time' => Carbon::now()->addDays(6)->addHours(2),
            'reason' => 'Komunikasi dengan tim R&D Pusat',
            'objective' => 'Mampu membaca instruksi kerja bahasa Mandarin',
            'status' => TrainingRequest::STATUS_APPROVED,
            'admin_note' => 'Disetujui. Materi modul akan disiapkan oleh tim Training.',
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => Carbon::now(),
        ]);

        Livewire::actingAs($this->karyawan, 'karyawan')
            ->test(PengajuanTraining::class)
            ->call('lihatDetail', $request->id)
            ->assertSet('selectedId', $request->id)
            ->assertSee('Pelatihan Bahasa Mandarin Teknis')
            ->assertSee('Disetujui. Materi modul akan disiapkan oleh tim Training.')
            ->call('tutupDetail')
            ->assertSet('selectedId', null);
    }
}
