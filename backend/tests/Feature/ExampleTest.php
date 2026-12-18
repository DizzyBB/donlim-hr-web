<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Models\Soal;
use App\Models\Ujian;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_landing_page_renders_cleanly_without_hero_and_footer(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Request Training');
        $response->assertSee('Pesan Ruang');
        $response->assertDontSee('/ujian-karyawan-baru');

        // Verify removed sections
        $response->assertDontSee('Cek Status Pengajuan Berdasarkan NIK');
        $response->assertDontSee('&copy; 2026 PT Donlim Indonesia. Seluruh hak cipta', false);
    }

    public function test_ujian_karyawan_baru_page_renders_token_form(): void
    {
        $response = $this->get(route('public.ujian.token'));

        $response->assertSuccessful();
        $response->assertSee('Ujian Karyawan Baru');
        $response->assertSee('Token Ujian');
        $response->assertSee('Nama Lengkap');
    }

    public function test_verify_token_starts_exam_session(): void
    {
        $karyawan = Karyawan::with('user')->first();
        if (! $karyawan) {
            $user = \App\Models\User::factory()->create();
            $karyawan = Karyawan::create([
                'user_id' => $user->id,
                'nik' => 'TESTKRY999',
                'role' => 'karyawan',
            ]);
            $karyawan->load('user');
        }

        $ujian = Ujian::where('jenis', 'karyawan_baru')->first();
        if (! $ujian) {
            $ujian = Ujian::create([
                'nama_ujian' => 'Ujian Token Test',
                'jenis' => 'karyawan_baru',
                'durasi_menit' => 60,
            ]);
        }

        \App\Models\UjianToken::updateOrCreate(
            ['token' => 'TOKEN999'],
            ['ujian_id' => $ujian->id, 'is_active' => true]
        );

        if ($ujian->soal()->count() === 0) {
            $soal = Soal::first();
            if (! $soal) {
                $soal = Soal::create([
                    'pertanyaan' => 'Soal Test Token',
                    'tipe' => 'pg',
                    'opsi' => ['A', 'B'],
                    'jawaban_index' => 0,
                ]);
            }
            $ujian->soal()->sync([$soal->id]);
        }

        // Clean previous HasilUjian for this karyawan
        \App\Models\HasilUjian::where('ujian_id', $ujian->id)
            ->where('karyawan_id', $karyawan->id)
            ->delete();

        $response = $this->post(route('public.ujian.verify'), [
            'nama' => $karyawan->nama,
            'token' => 'TOKEN999',
        ]);

        $response->assertRedirect();
        $this->assertAuthenticatedAs($karyawan, 'karyawan');

        $hasil = \App\Models\HasilUjian::where('ujian_id', $ujian->id)
            ->where('karyawan_id', $karyawan->id)
            ->first();

        $this->assertNotNull($hasil);
        $this->assertEquals('berlangsung', $hasil->status);
        $response->assertRedirect(route('karyawan.ujian.kerjakan', $hasil));
    }

    public function test_invalid_token_is_rejected(): void
    {
        $karyawan = Karyawan::with('user')->first();

        $response = $this->from(route('public.ujian.token'))->post(route('public.ujian.verify'), [
            'nama' => ($karyawan && $karyawan->nama) ? $karyawan->nama : 'Budi Santoso',
            'token' => 'SALAH_TOKEN_9999',
        ]);

        $response->assertRedirect(route('public.ujian.token'));
        $response->assertSessionHas('error');
    }

    public function test_public_training_request_with_email_stores_successfully(): void
    {
        $karyawan = Karyawan::with('user')->first();
        if (! $karyawan) {
            $user = \App\Models\User::factory()->create();
            $karyawan = Karyawan::create([
                'user_id' => $user->id,
                'nik' => 'TESTKRY001',
                'role' => 'karyawan',
            ]);
        }

        $response = $this->post(route('public.training.store'), [
            'nik' => $karyawan->nik,
            'email' => 'peserta.training@donlim.com',
            'title' => 'Pelatihan Keselamatan Kerja Listrik',
            'type' => 'external',
            'reason' => 'Peningkatan standar K3 operasional',
            'objective' => 'Memperoleh sertifikasi teknisi K3 listrik',
            'start_time' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'end_time' => now()->addDays(2)->addHours(3)->format('Y-m-d H:i:s'),
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('training_requests', [
            'karyawan_id' => $karyawan->id,
            'email' => 'peserta.training@donlim.com',
            'title' => 'Pelatihan Keselamatan Kerja Listrik',
            'kind' => 'training',
        ]);
    }

    public function test_public_room_booking_with_email_stores_successfully(): void
    {
        $karyawan = Karyawan::with('user')->first();
        if (! $karyawan) {
            $user = \App\Models\User::factory()->create();
            $karyawan = Karyawan::create([
                'user_id' => $user->id,
                'nik' => 'TESTKRY001',
                'role' => 'karyawan',
            ]);
        }

        $response = $this->post(route('public.room.store'), [
            'nik' => $karyawan->nik,
            'email' => 'pic.ruangan@donlim.com',
            'title' => 'Rapat Koordinasi Evaluasi Bulanan',
            'room_choice' => 'hrd',
            'start_time' => now()->addDays(5)->setTime(13, 0)->format('Y-m-d H:i:s'),
            'end_time' => now()->addDays(5)->setTime(15, 0)->format('Y-m-d H:i:s'),
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('training_requests', [
            'karyawan_id' => $karyawan->id,
            'email' => 'pic.ruangan@donlim.com',
            'title' => 'Rapat Koordinasi Evaluasi Bulanan',
            'kind' => 'room',
        ]);
    }

    public function test_public_training_validation_error_shows_clear_message(): void
    {
        $karyawan = Karyawan::with('user')->first();

        $response = $this->post(route('public.training.store'), [
            'nik' => $karyawan->nik,
            'email' => 'peserta@donlim.com',
            'title' => 'Training Test',
            'type' => 'external',
            'reason' => 'Alasan training',
            'objective' => 'Tujuan training',
            'start_time' => '2026-11-20 14:00',
            'end_time' => '2026-11-20 10:00', // Selesai lebih awal dari mulai!
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['end_time' => 'Waktu selesai harus lebih lambat dari waktu mulai pelaksanaan.'], null, 'training');
    }

    public function test_public_room_validation_error_shows_clear_message(): void
    {
        $karyawan = Karyawan::with('user')->first();

        $response = $this->post(route('public.room.store'), [
            'nik' => $karyawan->nik,
            'email' => 'pic@donlim.com',
            'title' => 'Pinjam Ruang Test',
            'room_choice' => 'hrd',
            'start_time' => '2026-11-20 14:00',
            'end_time' => '2026-11-20 10:00', // Selesai lebih awal dari mulai!
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['end_time' => 'Waktu selesai harus lebih lambat dari waktu mulai pemakaian.'], null, 'room');
    }
}
