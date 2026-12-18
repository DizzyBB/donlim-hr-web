<?php

namespace Tests\Feature;

use App\Http\Controllers\CandidatePortalController;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CandidatePortalPsikotesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.hr_backend.url', 'http://hr-backend.test/api');
        config()->set('services.hr_backend.token', 'test-token');
    }

    public function test_logged_in_candidate_starts_psikotes_and_stays_in_candidate_portal(): void
    {
        Http::fake([
            'http://hr-backend.test/api/ujian-tokens*' => Http::response([
                'data' => [
                    [
                        'id' => 7,
                        'ujian_id' => null,
                        'psikotes_id' => 1,
                        'token' => 'GJAV1S',
                        'is_active' => true,
                        'kuota_penggunaan' => null,
                        'jumlah_digunakan' => 0,
                        'masa_berlaku_mulai' => now()->subHour()->toISOString(),
                        'masa_berlaku_selesai' => now()->addDay()->toISOString(),
                        'ujian' => null,
                        'psikotes' => [
                            'id' => 1,
                            'nama_ujian' => 'Tes Kraepelin Kandidat',
                            'tipe_ujian' => 'kraepelin',
                            'durasi_menit' => 10,
                            'jenis' => 'karyawan_baru',
                            'kraepelin_config' => [
                                'arah' => 'bawah_ke_atas',
                                'jumlah_kolom' => 40,
                                'angka_per_kolom' => 25,
                                'detik_per_kolom' => 15,
                            ],
                            'butir_soal' => [],
                            'departemen' => null,
                        ],
                    ],
                ],
            ], 200),
            'http://hr-backend.test/api/recruitment/kandidat/overview*' => Http::response([
                'data' => [
                    'lamarans' => [],
                    'pemberkasan_mcu' => null,
                    'riwayat_psikotes' => [],
                ],
            ], 200),
            'http://hr-backend.test/api/lowongans*' => Http::response([
                'data' => [],
            ], 200),
        ]);

        $candidateSession = [
            CandidatePortalController::SESSION_KEY => [
                'id' => 99,
                'name' => 'Budi Santoso',
                'email' => 'budi@example.com',
                'nik' => '3321010101990001',
                'no_hp' => '08123456789',
            ],
        ];

        $startResponse = $this->withSession($candidateSession)->post('/psikotes/start', [
            'token' => 'GJAV1S',
            'nik' => '3321010101990001',
        ]);

        $startResponse->assertRedirect('/kandidat/psikotes');

        $portalResponse = $this->withSession([
            ...$candidateSession,
            'psikotes_token' => 'GJAV1S',
            'psikotes_nik' => '3321010101990001',
        ])->get('/kandidat/psikotes');

        $portalResponse->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('kandidat/psikotes')
            ->where('activeToken', 'GJAV1S')
            ->where('activeUjian.id', 1)
            ->where('activeUjian.psikotes_id', 1)
            ->where('activeUjian.source_type', 'psikotes')
            ->where('activeUjian.tipe_ujian', 'kraepelin')
            ->where('activeUjian.nama_ujian', 'Tes Kraepelin Kandidat')
        );
    }

    public function test_logged_in_candidate_hitting_public_psikotes_is_redirected_to_portal(): void
    {
        $response = $this->withSession([
            CandidatePortalController::SESSION_KEY => [
                'id' => 99,
                'name' => 'Budi Santoso',
                'email' => 'budi@example.com',
                'nik' => '3321010101990001',
            ],
        ])->get('/psikotes');

        $response->assertRedirect('/kandidat/psikotes');
    }

    public function test_submitting_psikotes_in_portal_sends_psikotes_id_and_returns_to_portal(): void
    {
        Http::fake([
            'http://hr-backend.test/api/recruitment/psikotes/submit' => Http::response([
                'message' => 'Jawaban psikotes berhasil disimpan.',
                'data' => [
                    'hasil_psikotes_id' => 12,
                    'status' => 'Menunggu Penilaian',
                ],
            ], 201),
        ]);

        $response = $this->withSession([
            CandidatePortalController::SESSION_KEY => [
                'id' => 99,
                'name' => 'Budi Santoso',
                'email' => 'budi@example.com',
                'nik' => '3321010101990001',
            ],
            'psikotes_token' => 'GJAV1S',
            'psikotes_nik' => '3321010101990001',
        ])->post('/psikotes/submit', [
            'ujian_id' => null,
            'psikotes_id' => 1,
            'source_type' => 'psikotes',
            'token' => 'GJAV1S',
            'nama_ujian' => 'Tes Kraepelin Kandidat',
            'total_soal' => 960,
            'jawaban' => [],
            'kraepelin_result' => [
                'total_dijawab' => 50,
                'total_benar' => 45,
                'total_salah' => 5,
                'akurasi' => 90,
                'rata_rata_per_kolom' => 1.25,
                'per_kolom' => [],
            ],
        ]);

        $response->assertRedirect('/kandidat/psikotes');
        $response->assertSessionHas('psikotes_success.synced', true);
        $response->assertSessionMissing('psikotes_token');

        Http::assertSent(fn ($req) => $req->url() === 'http://hr-backend.test/api/recruitment/psikotes/submit'
            && $req['psikotes_id'] === 1
            && $req['source_type'] === 'psikotes'
            && $req['nama_peserta'] === 'Budi Santoso'
            && $req['token'] === 'GJAV1S'
        );
    }

    public function test_candidate_portal_rejects_daftar_ujian_token(): void
    {
        Http::fake([
            'http://hr-backend.test/api/ujian-tokens*' => Http::response([
                'data' => [
                    [
                        'id' => 9,
                        'ujian_id' => 5,
                        'psikotes_id' => null,
                        'token' => 'UJN-ABC123',
                        'is_active' => true,
                        'kuota_penggunaan' => 10,
                        'jumlah_digunakan' => 0,
                        'ujian' => ['id' => 5, 'nama_ujian' => 'Ujian K3 Training'],
                        'psikotes' => null,
                    ],
                ],
            ], 200),
        ]);

        $response = $this->from('/kandidat/psikotes')->withSession([
            CandidatePortalController::SESSION_KEY => [
                'id' => 99,
                'name' => 'Budi Santoso',
                'email' => 'budi@example.com',
                'nik' => '3321010101990001',
            ],
        ])->post('/psikotes/start', [
            'token' => 'UJN-ABC123',
            'nik' => '3321010101990001',
        ]);

        $response->assertRedirect('/kandidat/psikotes');
        $response->assertSessionHasErrors('token');
        $response->assertSessionMissing('psikotes_token');
    }
}
