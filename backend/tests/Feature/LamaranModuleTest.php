<?php

namespace Tests\Feature;

use App\Filament\Resources\Lamarans\Pages\CreateLamaran;
use App\Filament\Resources\Lamarans\Pages\ListLamarans;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

class LamaranModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Lowongan $lowongan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Super Admin');

        $this->lowongan = Lowongan::create([
            'judul' => 'Operator Produksi Demak',
            'tipe' => 'full_time',
            'status' => 'open',
        ]);
    }

    public function test_admin_panel_lamaran_crud_and_status_modal_work(): void
    {
        $this->actingAs($this->admin);

        $this->get('/admin/lamarans')->assertSuccessful();
        $this->get('/admin/lamarans/create')->assertSuccessful();

        Livewire::test(CreateLamaran::class)
            ->fillForm([
                'lowongan_id' => $this->lowongan->id,
                'posisi' => 'Operator Produksi Demak',
                'nama_lengkap' => 'Rina Kusuma',
                'nik' => '3321012345678901',
                'no_hp' => '081234567890',
                'email' => 'rina@example.com',
                'domisili' => 'Demak',
                'pendidikan' => 'SMK',
                'status' => 'submitted',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $lamaran = Lamaran::where('nik', '3321012345678901')->first();
        $this->assertNotNull($lamaran);
        $this->assertMatchesRegularExpression('/^DLM-\d{8}-[A-Z0-9]{5}$/', $lamaran->kode_registrasi);

        Livewire::test(ListLamarans::class)
            ->callTableAction('updateStatus', $lamaran, data: [
                'status' => 'interview',
                'catatan_hr' => 'Lolos psikotes, jadwalkan interview HR.',
            ])
            ->assertHasNoTableActionErrors();

        $lamaran->refresh();
        $this->assertSame('interview', $lamaran->status);
        $this->assertSame('Lolos psikotes, jadwalkan interview HR.', $lamaran->catatan_hr);
    }

    public function test_api_lamarans_upload_cv_filter_update_and_delete_file(): void
    {
        Storage::fake('public');

        $this->getJson('/api/lamarans')->assertUnauthorized();

        Sanctum::actingAs($this->admin);

        $this->getJson('/api/resources')
            ->assertOk()
            ->assertJsonPath('resources.lamarans.readonly', false);

        // Validation 422 (Indonesian messages & attributes)
        $this->post('/api/lamarans', [
            'posisi' => 'Staff',
            'nama_lengkap' => '',
            'nik' => '123',
            'no_hp' => '',
            'email' => 'not-an-email',
            'domisili' => 'Demak',
            'pendidikan' => 'S1',
            'cv' => UploadedFile::fake()->create('photo.jpg', 100, 'image/jpeg'),
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'nama_lengkap' => 'Nama lengkap wajib diisi.',
                'nik' => 'NIK harus terdiri dari 16 digit angka.',
                'no_hp' => 'No. WhatsApp wajib diisi.',
                'email' => 'Format Email tidak valid.',
                'cv' => 'File CV harus berformat PDF.',
            ]);

        // Create with PDF CV upload (multipart/form-data)
        $pdf = UploadedFile::fake()->create('cv-pelamar.pdf', 512, 'application/pdf');

        $createRes = $this->post('/api/lamarans', [
            'lowongan_id' => $this->lowongan->id,
            'posisi' => 'Operator Produksi Demak',
            'nama_lengkap' => 'Andi Wijaya',
            'nik' => '3321098765432109',
            'no_hp' => '081298765432',
            'email' => 'andi@example.com',
            'domisili' => 'Semarang',
            'pendidikan' => 'D3 Teknik',
            'pengalaman' => '2 tahun di manufaktur',
            'cv' => $pdf,
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'submitted')
            ->assertJsonPath('data.lowongan.id', $this->lowongan->id);

        $id = $createRes->json('data.id');
        $cvPath = $createRes->json('data.cv_path');
        $kode = $createRes->json('data.kode_registrasi');

        $this->assertMatchesRegularExpression('/^DLM-\d{8}-[A-Z0-9]{5}$/', $kode);
        $this->assertNotNull($cvPath);
        Storage::disk('public')->assertExists($cvPath);

        // Show
        $this->getJson("/api/lamarans/{$id}")
            ->assertOk()
            ->assertJsonPath('data.kode_registrasi', $kode);

        // Filter & Search
        $this->getJson("/api/lamarans?status=submitted&lowongan_id={$this->lowongan->id}&nik=3321098765432109&search=Andi&all=1")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $id);

        // Update status & catatan_hr
        $this->patchJson("/api/lamarans/{$id}", [
            'status' => 'screening',
            'catatan_hr' => 'CV lengkap, lanjut screening.',
        ])->assertOk()
            ->assertJsonPath('data.status', 'screening')
            ->assertJsonPath('data.catatan_hr', 'CV lengkap, lanjut screening.');

        // Delete removes DB record AND CV file
        $this->deleteJson("/api/lamarans/{$id}")
            ->assertOk();

        $this->assertDatabaseMissing('lamarans', ['id' => $id]);
        Storage::disk('public')->assertMissing($cvPath);
    }

    public function test_api_hasil_ujians_supports_applicant_without_karyawan_id_and_renders_in_admin(): void
    {
        Sanctum::actingAs($this->admin);

        $ujian = \App\Models\Ujian::create([
            'nama_ujian' => 'Psikotes Pelamar Baru',
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 60,
        ]);

        $lamaran = Lamaran::create([
            'lowongan_id' => $this->lowongan->id,
            'posisi' => 'Operator Produksi Demak',
            'nama_lengkap' => 'Dedi Pratama',
            'nik' => '3321011122223333',
            'no_hp' => '081234500001',
            'email' => 'dedi@example.com',
            'domisili' => 'Demak',
            'pendidikan' => 'SMK',
        ]);

        $res = $this->postJson('/api/hasil-ujians', [
            'ujian_id' => $ujian->id,
            'lamaran_id' => $lamaran->id,
            'nama_peserta' => 'Dedi Pratama',
            'token_ujian' => 'TOK-PELAMAR-01',
            'skor' => 88.5,
            'status' => 'selesai',
            'waktu_mulai' => '2026-12-03T03:04:46.000Z',
            'waktu_selesai' => '2026-12-03T03:04:53.000Z',
        ])->assertCreated()
            ->assertJsonPath('data.karyawan_id', null)
            ->assertJsonPath('data.lamaran_id', $lamaran->id)
            ->assertJsonPath('data.nama_peserta', 'Dedi Pratama')
            ->assertJsonPath('data.token_ujian', 'TOK-PELAMAR-01')
            ->assertJsonPath('data.status', 'selesai_dinilai')
            ->assertJsonPath('data.nilai_total', '88.50');

        $this->assertDatabaseHas('hasil_ujians', [
            'id' => $res->json('data.id'),
            'waktu_mulai' => '2026-12-03 10:04:46',
            'waktu_selesai' => '2026-12-03 10:04:53',
        ]);

        $this->actingAs($this->admin, 'web')
            ->get('/admin/hasil-ujians')
            ->assertSuccessful()
            ->assertSee('Dedi Pratama')
            ->assertSee('Psikotes Pelamar Baru');
    }
}
