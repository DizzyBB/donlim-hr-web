<?php

namespace Tests\Feature;

use App\Models\HasilPsikotes;
use App\Models\Psikotes;
use App\Models\UjianToken;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HasilPsikotesAutoScoringTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminUser(): User
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Super Admin');

        return $user;
    }

    public function test_kraepelin_psikotes_auto_calculates_score_and_passing_status(): void
    {
        $psikotes = Psikotes::create([
            'nama_ujian' => 'Kraepelin Operator',
            'tipe_ujian' => 'kraepelin',
            'durasi_menit' => 15,
            'kraepelin_config' => [
                'jumlah_kolom' => 40,
                'angka_per_kolom' => 25,
                'detik_per_kolom' => 15,
                'arah' => 'bawah_ke_atas',
            ],
        ]);

        $token = UjianToken::create([
            'psikotes_id' => $psikotes->id,
            'token' => 'KRPL99',
            'is_active' => true,
        ]);

        $admin = $this->createAdminUser();
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/recruitment/psikotes/submit', [
                'psikotes_id' => $psikotes->id,
                'source_type' => 'psikotes',
                'token' => $token->token,
                'nama_ujian' => $psikotes->nama_ujian,
                'nama_peserta' => 'Siti Aminah',
                'nik' => '3321010101990002',
                'kraepelin_result' => [
                    'total_dijawab' => 100,
                    'total_benar' => 84,
                    'total_salah' => 16,
                    'akurasi' => 84,
                    'rata_rata_per_kolom' => 2.5,
                    'per_kolom' => [],
                ],
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.nilai_total', 84)
            ->assertJsonPath('data.status', 'Lulus');

        $hasil = HasilPsikotes::firstOrFail();
        $this->assertEquals(84.0, (float) $hasil->nilai_otomatis);
        $this->assertEquals(84.0, (float) $hasil->nilai);
        $this->assertSame('Lulus', $hasil->status);
        $this->assertSame('KRPL99', $hasil->token_ujian);
        $this->assertSame(84, $hasil->kraepelin_summary['total_benar']);
    }

    public function test_standar_objective_psikotes_auto_calculates_normalized_score_and_status(): void
    {
        $psikotes = Psikotes::create([
            'nama_ujian' => 'Tes Logika Dasar',
            'tipe_ujian' => 'standar',
            'durasi_menit' => 30,
            'butir_soal' => [
                [
                    'soal_id' => 1,
                    'tipe' => 'pg',
                    'bobot' => 20,
                    'pertanyaan' => '2 + 2 = ?',
                    'opsi' => ['3', '4', '5'],
                    'jawaban_index' => 1,
                ],
                [
                    'soal_id' => 2,
                    'tipe' => 'bs',
                    'bobot' => 20,
                    'pertanyaan' => 'Jakarta ibu kota Indonesia?',
                    'jawaban_singkat' => 'benar',
                ],
                [
                    'soal_id' => 3,
                    'tipe' => 'pg_kompleks',
                    'bobot' => 10,
                    'pertanyaan' => 'Pilih bilangan genap',
                    'opsi' => ['1', '2', '3', '4'],
                    'kunci_ganda' => [1, 3],
                ],
            ],
        ]);

        // Benar soal 1 (20) & soal 2 (20), salah soal 3 (0) -> 40/50 = 80.00 -> Lulus
        $eval = HasilPsikotes::evaluateAnswers($psikotes, [
            1 => 1,
            2 => 'benar',
            3 => [0, 1],
        ]);

        $this->assertEquals(80.0, $eval['nilai_otomatis']);
        $this->assertEquals(80.0, $eval['nilai']);
        $this->assertSame('Lulus', $eval['status']);
        $this->assertFalse($eval['has_manual']);

        // Hanya benar soal 3 (10/50 = 20.00 -> Tidak Lulus)
        $evalFail = HasilPsikotes::evaluateAnswers($psikotes, [
            1 => 0,
            2 => 'salah',
            3 => [3, 1],
        ]);

        $this->assertEquals(20.0, $evalFail['nilai_otomatis']);
        $this->assertEquals(20.0, $evalFail['nilai']);
        $this->assertSame('Tidak Lulus', $evalFail['status']);
    }

    public function test_standar_with_uraian_keeps_pending_then_recalculates_after_manual_scoring(): void
    {
        $psikotes = Psikotes::create([
            'nama_ujian' => 'Tes Campuran',
            'tipe_ujian' => 'standar',
            'durasi_menit' => 30,
            'butir_soal' => [
                [
                    'soal_id' => 10,
                    'tipe' => 'pg',
                    'bobot' => 50,
                    'pertanyaan' => 'Soal PG',
                    'opsi' => ['A', 'B'],
                    'jawaban_index' => 0,
                ],
                [
                    'soal_id' => 11,
                    'tipe' => 'ur',
                    'bobot' => 50,
                    'pertanyaan' => 'Jelaskan pengalaman kerja Anda.',
                ],
            ],
        ]);

        $eval = HasilPsikotes::evaluateAnswers($psikotes, [
            10 => 0,
            11 => 'Saya berpengalaman 3 tahun di bidang produksi.',
        ]);

        $this->assertEquals(50.0, $eval['nilai_otomatis']);
        $this->assertEquals(50.0, $eval['nilai']);
        $this->assertSame('Menunggu Penilaian', $eval['status']);

        $hasil = HasilPsikotes::create([
            'psikotes_id' => $psikotes->id,
            'nama_peserta' => 'Andi',
            'nilai_otomatis' => $eval['nilai_otomatis'],
            'nilai_manual' => 0,
            'nilai' => $eval['nilai'],
            'status' => $eval['status'],
            'detail_jawaban' => $eval['detail_jawaban'],
        ]);

        // HR memberi skor 35 dari 50 pada soal uraian -> 50 + 35 = 85 -> Lulus
        $details = $hasil->detail_jawaban;
        $details[1]['skor'] = 35;
        $hasil->update(['detail_jawaban' => $details]);
        $hasil->recalculateScore();
        $hasil->refresh();

        $this->assertEquals(50.0, (float) $hasil->nilai_otomatis);
        $this->assertEquals(35.0, (float) $hasil->nilai_manual);
        $this->assertEquals(85.0, (float) $hasil->nilai);
        $this->assertSame('Lulus', $hasil->status);
    }

    public function test_penilaian_psikotes_admin_page_renders_successfully(): void
    {
        $admin = $this->createAdminUser();

        $this->actingAs($admin)
            ->get('/admin/penilaian-psikotes')
            ->assertOk();
    }

    public function test_psikotes_and_penilaian_psikotes_permissions_are_registered_and_enforced(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);

        $modules = \App\Support\PermissionDefinition::modules();
        $this->assertArrayHasKey('psikotes', $modules);
        $this->assertArrayHasKey('hasil_psikotes', $modules);

        $limitedUser = User::factory()->create();

        $this->actingAs($limitedUser)
            ->get('/admin/psikotes')
            ->assertForbidden();

        $this->actingAs($limitedUser)
            ->get('/admin/penilaian-psikotes')
            ->assertForbidden();

        $limitedUser->givePermissionTo(['view_psikotes', 'view_hasil_psikotes']);

        $this->actingAs($limitedUser)
            ->get('/admin/psikotes')
            ->assertOk();

        $this->actingAs($limitedUser)
            ->get('/admin/penilaian-psikotes')
            ->assertOk();
    }
}
