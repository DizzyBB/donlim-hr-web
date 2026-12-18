<?php

namespace Tests\Feature;

use App\Models\Lamaran;
use App\Models\PemberkasanMcu;
use App\Models\PesanKontak;
use App\Models\ProposalKemitraan;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminNotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $kandidat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->admin = User::factory()->create([
            'email' => 'notif-admin@donlim.test',
            'password' => Hash::make('secret123'),
        ]);
        $this->admin->assignRole('Super Admin');

        Role::firstOrCreate(['name' => 'Kandidat', 'guard_name' => 'web']);
        $this->kandidat = User::factory()->create([
            'email' => 'kandidat-notif@donlim.test',
            'password' => Hash::make('secret123'),
        ]);
        $this->kandidat->assignRole('Kandidat');
    }

    public function test_new_records_send_database_notifications_only_to_authorized_admins(): void
    {
        PesanKontak::create([
            'nama' => 'Budi Santoso',
            'perusahaan' => 'PT Maju Jaya',
            'email' => 'budi@majujaya.co.id',
            'topik' => 'b2b-oem',
            'pesan' => 'Mohon informasi lebih lanjut mengenai kerja sama manufaktur.',
        ]);

        ProposalKemitraan::create([
            'nama_kampus' => 'Universitas Diponegoro',
            'nama_pic' => 'Dr. Siti',
            'email' => 'cdc@undip.ac.id',
            'no_hp' => '081298765432',
            'jenis_program' => 'campus_hiring',
            'deskripsi_program' => 'Pengajuan campus hiring untuk lulusan teknik.',
        ]);

        Lamaran::create([
            'posisi' => 'Staff QC',
            'nama_lengkap' => 'Rina Kartika',
            'nik' => '3321012345678911',
            'no_hp' => '081234567890',
            'email' => 'rina@example.com',
            'domisili' => 'Demak',
            'pendidikan' => 'S1',
        ]);

        PemberkasanMcu::create([
            'nik' => '3321012345678911',
            'nama_lengkap' => 'Rina Kartika',
            'no_hp' => '081234567890',
        ]);

        $this->assertSame(4, $this->admin->unreadNotifications()->count());
        $this->assertSame(0, $this->kandidat->unreadNotifications()->count());

        $titles = $this->admin->notifications()
            ->pluck('data')
            ->map(fn ($data) => $data['title'] ?? null)
            ->all();

        $this->assertContains('Inquiry Perusahaan Baru', $titles);
        $this->assertContains('Proposal Kemitraan Kampus Baru', $titles);
        $this->assertContains('Lamaran Baru Masuk', $titles);
        $this->assertContains('Pemberkasan & MCU Diunggah', $titles);
    }

    public function test_admin_panel_renders_with_database_notifications_enabled(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin')
            ->assertOk();
    }

    public function test_notifications_are_written_immediately_even_with_database_queue_driver(): void
    {
        config(['queue.default' => 'database']);

        PesanKontak::create([
            'nama' => 'Test Sync Notif',
            'email' => 'sync@example.com',
            'topik' => 'general',
            'pesan' => 'Notifikasi harus langsung masuk tanpa queue worker.',
        ]);

        $this->assertSame(1, $this->admin->unreadNotifications()->count());
    }

    public function test_candidate_cannot_submit_duplicate_active_lamaran_for_same_position(): void
    {
        Storage::fake('public');
        Sanctum::actingAs($this->admin);

        $payload = [
            'posisi' => 'Staff QC',
            'nama_lengkap' => 'Rina Kartika',
            'nik' => '3321012345678911',
            'no_hp' => '081234567890',
            'email' => 'rina@example.com',
            'domisili' => 'Demak',
            'pendidikan' => 'S1',
            'cv' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ];

        $first = $this->post('/api/v1/lamarans', $payload, ['Accept' => 'application/json'])
            ->assertCreated();

        $lamaranId = $first->json('data.id');

        // Second active application for same position must be rejected with 422
        $payload['cv'] = UploadedFile::fake()->create('cv2.pdf', 100, 'application/pdf');
        $this->post('/api/v1/lamarans', $payload, ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['posisi']);

        // Once rejected, candidate may apply again
        Lamaran::whereKey($lamaranId)->update(['status' => 'rejected']);

        $payload['cv'] = UploadedFile::fake()->create('cv3.pdf', 100, 'application/pdf');
        $this->post('/api/v1/lamarans', $payload, ['Accept' => 'application/json'])
            ->assertCreated();
    }
}
