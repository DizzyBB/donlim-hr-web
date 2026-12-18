<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Departemen;
use App\Models\HasilUjian;
use App\Models\Posisi;
use App\Models\Karyawan;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\UjianToken;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RecruitmentApiAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->superAdmin = User::factory()->create();
        $this->superAdmin->assignRole('Super Admin');
    }

    public function test_unused_legacy_audit_logs_table_is_dropped(): void
    {
        $this->assertFalse(Schema::hasTable('audit_logs'));
        $this->assertTrue(Schema::hasTable('activity_log'));
    }

    public function test_extended_models_enforce_rbac_policies_strictly(): void
    {
        $limitedRole = Role::firstOrCreate(['name' => 'Staff Terbatas', 'guard_name' => 'web']);
        $limitedUser = User::factory()->create();
        $limitedUser->assignRole($limitedRole);

        Sanctum::actingAs($limitedUser);

        foreach (['lowongans', 'lamarans', 'certificates', 'tna-plans', 'career-records', 'posisis'] as $resource) {
            $this->getJson("/api/v1/{$resource}")->assertForbidden();
        }

        $limitedRole->givePermissionTo('view_lowongans');
        $this->getJson('/api/v1/lowongans')->assertOk();
    }

    public function test_lamaran_status_endpoint_returns_minimal_safe_fields(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $dept = Departemen::firstOrCreate(['nama' => 'Produksi']);
        $posisi = Posisi::firstOrCreate(['nama' => 'Operator']);
        $lowongan = Lowongan::create([
            'judul' => 'Operator Produksi',
            'slug' => 'operator-produksi',
            'departemen_id' => $dept->id,
            'posisi_id' => $posisi->id,
            'status' => 'open',
            'lokasi' => 'JIPS Demak',
        ]);

        $lamaran = Lamaran::create([
            'kode_registrasi' => 'DLM-20261203-XY123',
            'lowongan_id' => $lowongan->id,
            'posisi' => 'Operator Produksi',
            'nama_lengkap' => 'Budi Santoso',
            'nik' => '3321012345678901',
            'no_hp' => '081234567890',
            'email' => 'rahasia@example.com',
            'domisili' => 'Demak',
            'pendidikan' => 'SMK',
            'status' => 'interview',
            'catatan_hr' => 'Hadir jam 09:00',
        ]);

        $response = $this->getJson('/api/v1/recruitment/lamaran-status?query=dlm-20261203-xy123')
            ->assertOk()
            ->assertJsonPath('data.found', true)
            ->assertJsonPath('data.kode_registrasi', $lamaran->kode_registrasi)
            ->assertJsonPath('data.departemen', 'Produksi')
            ->assertJsonPath('data.status', 'interview');

        $this->assertArrayNotHasKey('email', $response->json('data'));
        $this->assertArrayNotHasKey('no_hp', $response->json('data'));
        $this->assertArrayNotHasKey('cv_path', $response->json('data'));

        $this->getJson('/api/v1/recruitment/lamaran-status?query=0000000000000000')
            ->assertOk()
            ->assertJsonPath('data.found', false);
    }

    public function test_atomic_psikotes_submit_scores_answers_and_enforces_token_quota(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $ujian = Ujian::create([
            'nama_ujian' => 'Psikotes Calon Karyawan',
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 30,
        ]);

        $soal1 = Soal::create([
            'tipe' => 'pg',
            'pertanyaan' => '1 + 1 = ?',
            'opsi' => ['1', '2', '3'],
            'jawaban_index' => 1,
        ]);
        $soal2 = Soal::create([
            'tipe' => 'pg',
            'pertanyaan' => '3 + 3 = ?',
            'opsi' => ['5', '6', '7'],
            'jawaban_index' => 1,
        ]);

        $ujian->soal()->attach($soal1->id, ['bobot' => 50]);
        $ujian->soal()->attach($soal2->id, ['bobot' => 50]);

        $token = UjianToken::create([
            'ujian_id' => $ujian->id,
            'token' => 'DLM-QUOTA-1',
            'is_active' => true,
            'kuota_penggunaan' => 1,
            'jumlah_digunakan' => 0,
            'masa_berlaku_mulai' => now()->subHour(),
            'masa_berlaku_selesai' => now()->addHour(),
        ]);

        // Submit pertama berhasil dan skor benar = 50 (1 benar, 1 salah)
        $res = $this->postJson('/api/v1/recruitment/psikotes/submit', [
            'ujian_id' => $ujian->id,
            'token' => 'DLM-QUOTA-1',
            'nama_ujian' => $ujian->nama_ujian,
            'waktu_mulai' => now()->subMinutes(10)->toIso8601String(),
            'jawaban' => [
                $soal1->id => 1,
                $soal2->id => 0,
            ],
        ])->assertCreated()
            ->assertJsonPath('data.nilai_total', 50)
            ->assertJsonPath('data.terjawab', 2)
            ->assertJsonPath('data.status', 'selesai_dinilai');

        $hasilId = $res->json('data.hasil_ujian_id');
        $this->assertDatabaseHas('hasil_ujians', [
            'id' => $hasilId,
            'ujian_id' => $ujian->id,
            'token_ujian' => 'DLM-QUOTA-1',
        ]);
        $this->assertSame(2, HasilUjian::findOrFail($hasilId)->jawaban()->count());
        $this->assertSame(1, $token->fresh()->jumlah_digunakan);

        // Submit kedua ditolak karena kuota sudah habis
        $this->postJson('/api/v1/recruitment/psikotes/submit', [
            'ujian_id' => $ujian->id,
            'token' => 'DLM-QUOTA-1',
            'jawaban' => [$soal1->id => 1],
        ])->assertStatus(422);
    }

    public function test_scheduled_maintenance_commands_run_cleanly(): void
    {
        $ujian = Ujian::create([
            'nama_ujian' => 'Ujian Expired',
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 20,
        ]);

        $expiredToken = UjianToken::create([
            'ujian_id' => $ujian->id,
            'token' => 'EXP-001',
            'is_active' => true,
            'masa_berlaku_selesai' => now()->subDay(),
        ]);

        $activeToken = UjianToken::create([
            'ujian_id' => $ujian->id,
            'token' => 'ACT-001',
            'is_active' => true,
            'masa_berlaku_selesai' => now()->addDay(),
        ]);

        $this->assertSame(0, Artisan::call('hr:deactivate-expired-tokens'));
        $this->assertFalse($expiredToken->fresh()->is_active);
        $this->assertTrue($activeToken->fresh()->is_active);

        $user = User::factory()->create();
        $karyawan = Karyawan::create([
            'user_id' => $user->id,
            'nik' => 'EMP-CERT-01',
            'role' => 'karyawan',
        ]);
        Certificate::create([
            'karyawan_id' => $karyawan->id,
            'certification_type' => 'K3 Umum',
            'expires_at' => now()->addDays(10),
            'is_renewed' => false,
        ]);

        $this->assertSame(0, Artisan::call('hr:check-expiring-certificates'));
    }

    public function test_pemberkasan_mcu_api_and_filament_admin_page_work(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $this->postJson('/api/v1/pemberkasan-mcus', [
            'nik' => '3321012345678909',
            'nama_lengkap' => 'Akhie',
            'no_hp' => '081234567890',
            'jenis_kegiatan' => 'PEMBERKASAN_MCU',
            'catatan_hr' => 'Berkas diterima',
        ])->assertCreated()
            ->assertJsonPath('data.nama_lengkap', 'Akhie');

        $this->actingAs($this->superAdmin, 'web');
        $this->get('/admin/pemberkasan-mcus')->assertOk()->assertSee('Akhie');
        \Livewire\Livewire::test(\App\Filament\Resources\PemberkasanMcus\Pages\ListPemberkasanMcus::class)
            ->assertOk()
            ->assertSee('Akhie');
    }

    public function test_kandidat_account_api_uses_users_table_with_kandidat_role_and_is_blocked_from_admin(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $registerRes = $this->postJson('/api/v1/recruitment/kandidat/register', [
            'name' => 'Rina Kartika',
            'nik' => '3321012345678933',
            'email' => 'rina.kandidat@example.com',
            'no_hp' => '081234567890',
            'password' => 'password123',
        ])->assertCreated()
            ->assertJsonPath('data.role', 'Kandidat');

        $userId = (int) $registerRes->json('data.id');
        $user = User::with('kandidat')->findOrFail($userId);
        $this->assertTrue($user->hasRole('Kandidat'));
        $this->assertTrue($user->isKandidat());
        $this->assertSame('3321012345678933', $user->kandidat?->nik);
        $this->assertDatabaseHas('kandidats', ['user_id' => $userId, 'nik' => '3321012345678933']);

        // Login via NIK
        $this->postJson('/api/v1/recruitment/kandidat/login', [
            'identifier' => '3321012345678933',
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonPath('data.email', 'rina.kandidat@example.com');

        // Update profile
        $this->patchJson("/api/v1/recruitment/kandidat/{$userId}", [
            'name' => 'Rina Kartika Sari',
            'nik' => '3321012345678933',
            'no_hp' => '081299990000',
            'domisili' => 'Demak',
        ])->assertOk()
            ->assertJsonPath('data.domisili', 'Demak');

        // Kandidat tidak boleh masuk Filament /admin
        $this->actingAs($user, 'web')
            ->get('/admin')
            ->assertForbidden();
    }
}
