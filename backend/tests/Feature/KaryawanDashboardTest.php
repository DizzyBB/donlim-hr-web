<?php

namespace Tests\Feature;

use App\Models\Departemen;
use App\Models\HasilUjian;
use App\Models\Karyawan;
use App\Models\Soal;
use App\Models\TrainingRequest;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

class KaryawanDashboardTest extends TestCase
{
    public function test_unauthenticated_user_cannot_access_karyawan_dashboard(): void
    {
        $response = $this->get(route('karyawan.dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_karyawan_can_access_dashboard_and_see_components(): void
    {
        $departemen = Departemen::firstOrCreate(
            ['nama' => 'IT Testing Dept'],
            ['kode' => 'IT-TEST-' . Str::random(4)]
        );

        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi.' . Str::random(6) . '@donlim.test',
        ]);

        $karyawan = Karyawan::create([
            'user_id' => $user->id,
            'nik' => 'KRY' . rand(100000, 999999),
            'posisi' => 'Staff IT Specialist',
            'departemen_id' => $departemen->id,
            'role' => 'karyawan',
        ]);

        // Create an available exam
        $ujian = Ujian::create([
            'nama_ujian' => 'Ujian Kompetensi Frontend ' . Str::random(4),
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 45,
            'passing_grade' => 75,
            'is_active' => true,
        ]);

        // Add a question to make it available
        $soal = Soal::create([
            'pertanyaan' => 'Pertanyaan uji dashboard ' . Str::random(5),
            'tipe' => 'pg',
            'opsi' => ['A' => 'Opsi 1', 'B' => 'Opsi 2'],
            'kunci' => 'A',
        ]);
        $ujian->soal()->attach($soal->id, ['bobot' => 100]);

        // Create completed exam history
        $ujianSelesai = Ujian::create([
            'nama_ujian' => 'Ujian K3 Dasar ' . Str::random(4),
            'jenis' => 'perorangan',
            'karyawan_id' => $karyawan->id,
            'durasi_menit' => 30,
            'passing_grade' => 70,
            'is_active' => true,
        ]);
        $ujianSelesai->soal()->attach($soal->id, ['bobot' => 100]);

        $hasilUjian = HasilUjian::create([
            'ujian_id' => $ujianSelesai->id,
            'karyawan_id' => $karyawan->id,
            'status' => 'selesai_dinilai',
            'nilai_pilihan_ganda' => 88.5,
            'nilai_total' => 88.5,
            'waktu_mulai' => now()->subHours(2),
            'waktu_selesai' => now()->subHour(),
        ]);

        // Create training request
        TrainingRequest::create([
            'karyawan_id' => $karyawan->id,
            'title' => 'Pelatihan Keamanan Siber ' . Str::random(4),
            'start_time' => now()->addDays(3),
            'end_time' => now()->addDays(3)->addHours(2),
            'participants_count' => 5,
            'status' => 'approved',
        ]);

        $response = $this->actingAs($karyawan, 'karyawan')->get(route('karyawan.dashboard'));

        $response->assertOk();
        $response->assertSee('Budi Santoso');
        $response->assertSee($karyawan->nik);
        $response->assertSee('Staff IT Specialist');
        $response->assertSee('Ujian Tersedia');
        $response->assertSee('Ujian Selesai');
        $response->assertSee('Rata-rata Skor');
        $response->assertSee('Training &amp; Ruangan', false);
        $response->assertSee('Pengembangan Diri &amp; Potensi', false);
    }
}
