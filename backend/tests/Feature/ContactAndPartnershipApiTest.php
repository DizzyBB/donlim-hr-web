<?php

namespace Tests\Feature;

use App\Models\PesanKontak;
use App\Models\ProposalKemitraan;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ContactAndPartnershipApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->admin = User::factory()->create([
            'email' => 'contact-admin@donlim.test',
            'password' => Hash::make('secret123'),
        ]);
        $this->admin->assignRole('Super Admin');
    }

    public function test_pesan_kontaks_api_crud_works(): void
    {
        Sanctum::actingAs($this->admin);

        $createRes = $this->postJson('/api/v1/pesan-kontaks', [
            'nama' => 'Budi Santoso',
            'perusahaan' => 'PT Maju Jaya',
            'email' => 'budi@majujaya.co.id',
            'telepon' => '081234567890',
            'topik' => 'OEM / ODM',
            'pesan' => 'Kami tertarik berdiskusi mengenai kerja sama manufaktur.',
        ])->assertCreated()
            ->assertJsonPath('data.nama', 'Budi Santoso')
            ->assertJsonPath('data.status', 'baru');

        $id = $createRes->json('data.id');
        $kodeInquiry = $createRes->json('data.kode_inquiry');

        $this->assertNotEmpty($kodeInquiry);
        $this->assertStringStartsWith('INQ-', $kodeInquiry);

        $this->getJson('/api/v1/pesan-kontaks?search=Budi')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'budi@majujaya.co.id');

        $this->getJson("/api/v1/pesan-kontaks?kode_inquiry={$kodeInquiry}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.kode_inquiry', $kodeInquiry);

        $this->getJson('/api/v1/pesan-kontaks?email=budi@majujaya.co.id')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.kode_inquiry', $kodeInquiry);

        $this->putJson("/api/v1/pesan-kontaks/{$id}", [
            'status' => 'diproses',
            'catatan_admin' => 'Sudah dihubungi via telepon.',
        ])->assertOk()
            ->assertJsonPath('data.status', 'diproses')
            ->assertJsonPath('data.catatan_admin', 'Sudah dihubungi via telepon.');

        $this->assertDatabaseHas('pesan_kontaks', [
            'id' => $id,
            'status' => 'diproses',
        ]);
    }

    public function test_proposal_kemitraans_api_stores_proposal_file_and_generates_kode(): void
    {
        Storage::fake('public');
        Sanctum::actingAs($this->admin);

        $file = UploadedFile::fake()->create('proposal-undip.pdf', 250, 'application/pdf');

        $createRes = $this->post('/api/v1/proposal-kemitraans', [
            'nama_kampus' => 'Universitas Diponegoro',
            'nama_pic' => 'Dr. Siti Aminah',
            'posisi_pic' => 'Kepala Career Center',
            'email' => 'career@undip.ac.id',
            'no_hp' => '081298765432',
            'jenis_program' => 'campus_hiring',
            'deskripsi_program' => 'Pengajuan campus hiring untuk lulusan Teknik Industri.',
            'proposal_file' => $file,
        ], ['Accept' => 'application/json'])->assertCreated();

        $kode = $createRes->json('data.kode_proposal');
        $path = $createRes->json('data.proposal_path');

        $this->assertNotEmpty($kode);
        $this->assertStringStartsWith('KMP-', $kode);
        $this->assertNotEmpty($path);
        Storage::disk('public')->assertExists($path);

        $this->getJson('/api/v1/proposal-kemitraans?search=Diponegoro')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.kode_proposal', $kode);

        $this->getJson("/api/v1/proposal-kemitraans?kode_proposal={$kode}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.kode_proposal', $kode);

        $this->getJson('/api/v1/proposal-kemitraans?email=career@undip.ac.id')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama_kampus', 'Universitas Diponegoro');
    }

    public function test_admin_can_access_pesan_kontaks_and_proposal_kemitraans_filament_pages(): void
    {
        PesanKontak::create([
            'nama' => 'Andi Wijaya',
            'email' => 'andi@example.com',
            'topik' => 'Karier',
            'pesan' => 'Tanya jadwal rekrutmen.',
            'status' => 'baru',
        ]);

        ProposalKemitraan::create([
            'nama_kampus' => 'Politeknik Negeri Semarang',
            'nama_pic' => 'Hendra',
            'email' => 'hendra@polines.ac.id',
            'no_hp' => '081234500000',
            'jenis_program' => 'magang',
            'deskripsi_program' => 'Kerja sama magang MBKM semester genap.',
            'status' => 'baru',
        ]);

        $this->actingAs($this->admin)
            ->get('/admin/pesan-kontaks')
            ->assertOk()
            ->assertSee('Andi Wijaya');

        $this->actingAs($this->admin)
            ->get('/admin/proposal-kemitraans')
            ->assertOk()
            ->assertSee('Politeknik Negeri Semarang');
    }
}
