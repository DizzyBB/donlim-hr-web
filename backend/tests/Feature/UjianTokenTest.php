<?php

namespace Tests\Feature;

use App\Models\Departemen;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\UjianToken;
use App\Models\User;
use Tests\TestCase;

class UjianTokenTest extends TestCase
{
    private function getAdminUser(): User
    {
        $admin = User::first();
        if (! $admin) {
            $admin = User::create([
                'name' => 'Admin HR',
                'email' => 'admin_test@donlim.test',
                'password' => bcrypt('password123'),
            ]);
        }
        return $admin;
    }

    public function test_ujians_table_has_no_token_column_and_relates_to_ujian_tokens(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('ujians', 'token'));

        $ujian = Ujian::create([
            'nama_ujian' => 'Ujian Relasi Token Test',
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 60,
        ]);

        $token1 = UjianToken::create([
            'ujian_id' => $ujian->id,
            'token' => 'SESI_PAGI_' . rand(100, 999),
            'keterangan' => 'Sesi Pagi',
            'is_active' => true,
        ]);

        $token2 = UjianToken::create([
            'ujian_id' => $ujian->id,
            'token' => 'SESI_SIANG_' . rand(100, 999),
            'keterangan' => 'Sesi Siang',
            'is_active' => true,
        ]);

        $this->assertCount(2, $ujian->fresh()->tokens);
        $this->assertEquals($token2->token, $ujian->fresh()->latestToken->token);
    }

    public function test_admin_can_access_manajemen_token_page(): void
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->get('/admin/ujian-tokens');

        $response->assertSuccessful();
        $response->assertSee('Manajemen Token');
    }

    public function test_admin_can_access_create_token_page(): void
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->get('/admin/ujian-tokens/create');

        $response->assertSuccessful();
        $response->assertSee('Buat Token Ujian');
        $response->assertSee('Kode Token');
        $response->assertSee('Ujian');
    }

    public function test_admin_can_access_ujian_edit_page_with_tokens_relation(): void
    {
        $admin = $this->getAdminUser();
        $ujian = Ujian::first() ?? Ujian::create([
            'nama_ujian' => 'Ujian Relasi Test',
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 60,
        ]);

        $response = $this->actingAs($admin)->get("/admin/ujians/{$ujian->id}/edit");

        $response->assertSuccessful();
        $response->assertSee('Token Ujian Terkait');
    }

    public function test_candidate_can_start_exam_using_ujian_token(): void
    {
        $dept = Departemen::first() ?? Departemen::create([
            'kode' => 'HR',
            'nama' => 'Human Resources',
            'is_active' => true,
        ]);

        $soal = Soal::first() ?? Soal::create([
            'tipe_soal' => 'pg',
            'pertanyaan' => 'Pertanyaan uji token?',
            'opsi_a' => 'A',
            'opsi_b' => 'B',
            'opsi_c' => 'C',
            'opsi_d' => 'D',
            'opsi_e' => 'E',
            'kunci_jawaban' => 'a',
        ]);

        $ujian = Ujian::create([
            'nama_ujian' => 'Ujian Batch Token Test',
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 60,
        ]);
        $ujian->soal()->attach($soal->id, ['bobot' => 100]);

        $tokenStr = 'TOKEN_' . rand(1000, 9999);
        $tokenRecord = UjianToken::create([
            'ujian_id' => $ujian->id,
            'token' => $tokenStr,
            'keterangan' => 'Sesi Uji Coba Token',
            'is_active' => true,
            'kuota_penggunaan' => 10,
            'jumlah_digunakan' => 0,
        ]);

        $response = $this->post(route('public.ujian.verify'), [
            'nama' => 'Peserta Uji Token',
            'departemen_id' => $dept->id,
            'token' => $tokenStr,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $this->assertStringContainsString('/karyawan/pengerjaan/', $response->headers->get('Location'));

        $tokenRecord->refresh();
        $this->assertEquals(1, $tokenRecord->jumlah_digunakan);
    }

    public function test_inactive_ujian_token_is_rejected(): void
    {
        $dept = Departemen::first() ?? Departemen::create([
            'kode' => 'PROD',
            'nama' => 'Produksi',
            'is_active' => true,
        ]);

        $ujian = Ujian::create([
            'nama_ujian' => 'Ujian Nonaktif Token Test',
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 60,
        ]);

        $tokenStr = 'NONAKTIF_' . rand(1000, 9999);
        UjianToken::create([
            'ujian_id' => $ujian->id,
            'token' => $tokenStr,
            'is_active' => false,
        ]);

        $response = $this->from(route('public.ujian.token'))->post(route('public.ujian.verify'), [
            'nama' => 'Peserta Coba Nonaktif',
            'departemen_id' => $dept->id,
            'token' => $tokenStr,
        ]);

        $response->assertRedirect(route('public.ujian.token'));
        $response->assertSessionHas('error');
    }

    public function test_expired_ujian_token_is_rejected(): void
    {
        $dept = Departemen::first();

        $ujian = Ujian::create([
            'nama_ujian' => 'Ujian Expired Token Test',
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 60,
        ]);

        $tokenStr = 'EXP_' . rand(1000, 9999);
        UjianToken::create([
            'ujian_id' => $ujian->id,
            'token' => $tokenStr,
            'is_active' => true,
            'masa_berlaku_selesai' => now()->subHours(2),
        ]);

        $response = $this->from(route('public.ujian.token'))->post(route('public.ujian.verify'), [
            'nama' => 'Peserta Coba Expired',
            'departemen_id' => $dept ? $dept->id : null,
            'token' => $tokenStr,
        ]);

        $response->assertRedirect(route('public.ujian.token'));
        $response->assertSessionHas('error');
    }

    public function test_full_quota_ujian_token_is_rejected(): void
    {
        $dept = Departemen::first();

        $ujian = Ujian::create([
            'nama_ujian' => 'Ujian Full Quota Token Test',
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 60,
        ]);

        $tokenStr = 'FULL_' . rand(1000, 9999);
        UjianToken::create([
            'ujian_id' => $ujian->id,
            'token' => $tokenStr,
            'is_active' => true,
            'kuota_penggunaan' => 5,
            'jumlah_digunakan' => 5,
        ]);

        $response = $this->from(route('public.ujian.token'))->post(route('public.ujian.verify'), [
            'nama' => 'Peserta Coba Full',
            'departemen_id' => $dept ? $dept->id : null,
            'token' => $tokenStr,
        ]);

        $response->assertRedirect(route('public.ujian.token'));
        $response->assertSessionHas('error');
    }

    public function test_ujians_table_shows_latest_token_and_indicates_additional_tokens(): void
    {
        $admin = $this->getAdminUser();

        $ujian = Ujian::create([
            'nama_ujian' => 'Ujian Multi Token Check ' . time(),
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 60,
        ]);

        $token1 = 'TOK_A_' . rand(100, 999);
        $token2 = 'TOK_B_' . rand(100, 999);

        UjianToken::create([
            'ujian_id' => $ujian->id,
            'token' => $token1,
            'keterangan' => 'Batch 1',
            'is_active' => true,
            'created_at' => now()->subMinutes(10),
        ]);

        UjianToken::create([
            'ujian_id' => $ujian->id,
            'token' => $token2,
            'keterangan' => 'Batch 2',
            'is_active' => true,
            'created_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get('/admin/ujians');

        $response->assertSuccessful();
        $response->assertSee($token2);
        $response->assertSee('+ 1 token lainnya');
        $response->assertSee('Daftar Token');
    }

    public function test_manajemen_token_section_is_removed_from_create_and_edit_ujian(): void
    {
        $admin = $this->getAdminUser();

        $ujian = Ujian::first() ?? Ujian::create([
            'nama_ujian' => 'Ujian Clean Form Check',
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 60,
        ]);

        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Resources\Ujians\Pages\CreateUjian::class)
            ->assertFormFieldExists('nama_ujian')
            ->assertFormFieldExists('durasi_menit')
            ->assertFormFieldExists('jenis')
            ->assertFormFieldDoesNotExist('token')
            ->assertFormFieldDoesNotExist('token_mulai')
            ->assertFormFieldDoesNotExist('token_selesai');

        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Resources\Ujians\Pages\EditUjian::class, ['record' => $ujian->id])
            ->assertFormFieldExists('nama_ujian')
            ->assertFormFieldExists('durasi_menit')
            ->assertFormFieldExists('jenis')
            ->assertFormFieldDoesNotExist('token')
            ->assertFormFieldDoesNotExist('token_mulai')
            ->assertFormFieldDoesNotExist('token_selesai');
    }

    public function test_creating_ujian_does_not_automatically_generate_token(): void
    {
        $admin = $this->getAdminUser();

        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Resources\Ujians\Pages\CreateUjian::class)
            ->fillForm([
                'nama_ujian' => 'Ujian Manual Token Test ' . time(),
                'durasi_menit' => 45,
                'jenis' => 'karyawan_baru',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $ujian = Ujian::where('nama_ujian', 'like', 'Ujian Manual Token Test%')->latest()->first();
        $this->assertNotNull($ujian);
        $this->assertEquals(0, $ujian->tokens()->count(), 'Ujian baru tidak boleh memiliki token otomatis.');
    }

    public function test_quick_store_token_endpoint_creates_token_and_returns_json(): void
    {
        $admin = $this->getAdminUser();

        $ujian = Ujian::create([
            'nama_ujian' => 'Ujian Quick Store Token Test',
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 60,
        ]);

        $tokenCode = 'QUICK_' . rand(100, 999);

        $response = $this->actingAs($admin)->postJson(route('admin.ujian-tokens.quick-store'), [
            'ujian_id' => $ujian->id,
            'token' => $tokenCode,
            'keterangan' => 'Sesi Instan Cepat',
            'kuota_penggunaan' => 25,
            'is_active' => true,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'token' => [
                'token' => $tokenCode,
                'keterangan' => 'Sesi Instan Cepat',
                'kuota_penggunaan' => 25,
                'is_active' => true,
            ],
        ]);

        $this->assertDatabaseHas('ujian_tokens', [
            'ujian_id' => $ujian->id,
            'token' => $tokenCode,
            'kuota_penggunaan' => 25,
        ]);
    }

    public function test_quick_store_token_validates_required_fields(): void
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->postJson(route('admin.ujian-tokens.quick-store'), [
            'token' => '',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['ujian_id', 'token']);
    }

    public function test_quick_store_token_rejects_duplicate_token(): void
    {
        $admin = $this->getAdminUser();

        $ujian = Ujian::create([
            'nama_ujian' => 'Ujian Token Unik Test',
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 60,
        ]);

        $tokenCode = 'DUP_' . rand(1000, 9999);

        UjianToken::create([
            'ujian_id' => $ujian->id,
            'token' => $tokenCode,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->postJson('/admin/ujian-tokens/quick-store', [
            'ujian_id' => $ujian->id,
            'token' => $tokenCode,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['token']);
    }
}



