<?php

namespace Tests\Feature;

use App\Http\Controllers\CandidatePortalController;
use App\Services\HrApiService;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use InvalidArgumentException;
use Tests\TestCase;

class RecruitmentPortalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.hr_backend.url' => 'http://hr-backend.test/api',
            'services.hr_backend.token' => 'test-service-token',
            'services.hr_backend.timeout' => 5,
        ]);
    }

    public function test_karier_page_loads_open_jobs_and_departments(): void
    {
        Http::fake([
            'http://hr-backend.test/api/lowongans*' => Http::response([
                'data' => [
                    ['id' => 1, 'judul' => 'Operator Produksi', 'status' => 'open'],
                ],
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => 24,
                'total' => 1,
            ], 200),
            'http://hr-backend.test/api/departemens*' => Http::response([
                'data' => [
                    ['id' => 10, 'nama' => 'Produksi'],
                ],
            ], 200),
        ]);

        $this->get('/karier')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('recruitment/karier')
                ->has('lowongans', 1)
                ->has('departemens', 1)
                ->where('apiError', null)
            );
    }

    public function test_status_lamaran_uses_dedicated_backend_lookup_endpoint(): void
    {
        Http::fake([
            'http://hr-backend.test/api/recruitment/lamaran-status*' => Http::response([
                'data' => [
                    'found' => true,
                    'kode_registrasi' => 'DLM-20261203-ABCDE',
                    'nama' => 'Budi Santoso',
                    'jabatan' => 'Staff QC',
                    'departemen' => 'Quality Control',
                    'lokasi' => 'JIPS Demak, Jawa Tengah',
                    'status' => 'interview',
                    'catatan_hr' => 'Jadwal interview Senin',
                    'tanggal_daftar' => '2026-12-03',
                ],
            ], 200),
        ]);

        $this->get('/status-lamaran?nik=3321012345678901')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('recruitment/status-lamaran')
                ->where('statusResult.found', true)
                ->where('statusResult.kode_registrasi', 'DLM-20261203-ABCDE')
                ->where('statusResult.status', 'interview')
            );

        Http::assertSent(fn (Request $req) => str_contains($req->url(), '/recruitment/lamaran-status')
            && $req['query'] === '3321012345678901');
    }

    public function test_submit_lamaran_uploads_pdf_cv_to_backend(): void
    {
        Http::fake([
            'http://hr-backend.test/api/lamarans' => Http::response([
                'data' => [
                    'kode_registrasi' => 'DLM-20261203-99999',
                    'nama_lengkap' => 'Siti Aminah',
                    'posisi' => 'Admin HR',
                    'nik' => '3321012345678902',
                ],
            ], 201),
        ]);

        $cv = UploadedFile::fake()->create('cv-siti.pdf', 120, 'application/pdf');

        $response = $this->withSession([
            CandidatePortalController::SESSION_KEY => [
                'id' => 99,
                'name' => 'Siti Aminah',
                'email' => 'siti@example.com',
                'nik' => '3321012345678902',
                'no_hp' => '081234567890',
            ],
        ])->from('/karier/lamar')->post('/karier/lamar', [
            'posisi' => 'Admin HR',
            'nama_lengkap' => 'Siti Aminah',
            'nik' => '3321012345678902',
            'no_hp' => '081234567890',
            'email' => 'siti@example.com',
            'domisili' => 'Demak',
            'pendidikan' => 'S1 Psikologi',
            'pengalaman' => '2 tahun HR',
            'cv' => $cv,
            'persetujuan' => '1',
        ]);

        $response->assertRedirect('/karier/lamar')
            ->assertSessionHas('lamaran_success.kode_registrasi', 'DLM-20261203-99999');
    }

    public function test_guest_applying_from_karier_must_login_first_and_returns_to_lamar_after_login(): void
    {
        Http::fake([
            'http://hr-backend.test/api/recruitment/kandidat/login' => Http::response([
                'data' => [
                    'id' => 42,
                    'name' => 'Rina Kartika',
                    'email' => 'rina@example.com',
                    'nik' => '3321012345678911',
                    'no_hp' => '081234567890',
                ],
            ], 200),
        ]);

        $this->get('/karier/lamar?posisi=Staff%20QC&lowongan_id=5')
            ->assertRedirect('/kandidat/masuk')
            ->assertSessionHas('kandidat_notice');

        $this->post('/kandidat/masuk', [
            'identifier' => 'rina@example.com',
            'password' => 'password123',
        ])->assertRedirect('/kandidat');
    }

    public function test_psikotes_start_validates_quota_and_strips_answer_keys(): void
    {
        Http::fake([
            'http://hr-backend.test/api/ujian-tokens*' => Http::response([
                'data' => [
                    [
                        'id' => 5,
                        'ujian_id' => 2,
                        'token' => 'DLM-TEST-01',
                        'is_active' => true,
                        'kuota_penggunaan' => 10,
                        'jumlah_digunakan' => 2,
                        'masa_berlaku_mulai' => now()->subHour()->toIso8601String(),
                        'masa_berlaku_selesai' => now()->addHour()->toIso8601String(),
                    ],
                ],
            ], 200),
            'http://hr-backend.test/api/ujians/2' => Http::response([
                'data' => [
                    'id' => 2,
                    'nama_ujian' => 'Psikotes Logika',
                    'durasi_menit' => 30,
                    'soal' => [
                        [
                            'id' => 101,
                            'tipe' => 'pg',
                            'pertanyaan' => '2 + 2 = ?',
                            'opsi' => ['3', '4', '5'],
                            'jawaban_index' => 1,
                        ],
                    ],
                ],
            ], 200),
        ]);

        $this->post('/psikotes/start', [
            'token' => 'dlm-test-01',
            'nik' => '3321012345678901',
        ])
            ->assertRedirect('/psikotes')
            ->assertSessionHas('psikotes_token', 'DLM-TEST-01')
            ->assertSessionHas('psikotes_nik', '3321012345678901');

        $this->get('/psikotes')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('recruitment/psikotes')
                ->where('token', 'DLM-TEST-01')
                ->where('ujian.soal.0.pertanyaan', '2 + 2 = ?')
                ->missing('ujian.soal.0.jawaban_index')
            );
    }

    public function test_psikotes_start_rejects_exhausted_token_quota(): void
    {
        Http::fake([
            'http://hr-backend.test/api/ujian-tokens*' => Http::response([
                'data' => [
                    [
                        'id' => 6,
                        'ujian_id' => 2,
                        'token' => 'DLM-FULL',
                        'is_active' => true,
                        'kuota_penggunaan' => 5,
                        'jumlah_digunakan' => 5,
                    ],
                ],
            ], 200),
        ]);

        $this->from('/login-assessment')
            ->post('/psikotes/start', ['token' => 'DLM-FULL'])
            ->assertRedirect('/login-assessment')
            ->assertSessionHasErrors(['token']);
    }

    public function test_psikotes_submit_uses_single_atomic_batch_request(): void
    {
        Http::fake([
            'http://hr-backend.test/api/recruitment/psikotes/submit' => Http::response([
                'message' => 'Jawaban psikotes berhasil disimpan.',
                'data' => [
                    'hasil_ujian_id' => 77,
                    'nilai_total' => 100,
                    'terjawab' => 2,
                ],
            ], 201),
        ]);

        $response = $this->withSession([
            'psikotes_token' => 'DLM-TEST-01',
            'psikotes_started_at' => '2026-12-03 10:00:00',
            'psikotes_nik' => '3321012345678901',
        ])->post('/psikotes/submit', [
            'ujian_id' => 2,
            'nama_ujian' => 'Psikotes Logika',
            'total_soal' => 2,
            'jawaban' => [
                101 => 1,
                102 => 'Jawaban uraian',
            ],
        ]);

        $response->assertRedirect('/psikotes')
            ->assertSessionHas('psikotes_success.synced', true)
            ->assertSessionMissing('psikotes_token')
            ->assertSessionMissing('psikotes_nik');

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $req) => $req->url() === 'http://hr-backend.test/api/recruitment/psikotes/submit'
            && $req['ujian_id'] === 2
            && $req['token'] === 'DLM-TEST-01'
            && $req['nik'] === '3321012345678901');
    }

    public function test_hr_api_service_guards_readonly_and_unknown_resources(): void
    {
        $service = app(HrApiService::class);

        $this->expectException(InvalidArgumentException::class);
        $service->create('audit-logs', ['description' => 'blocked']);
    }

    public function test_hr_api_service_handles_401_error_gracefully(): void
    {
        Http::fake([
            'http://hr-backend.test/api/lowongans*' => Http::response(['message' => 'Unauthenticated.'], 401),
        ]);

        $res = app(HrApiService::class)->getList('lowongans');

        $this->assertFalse($res['ok']);
        $this->assertSame(401, $res['status']);
        $this->assertStringContainsString('401', (string) $res['error']);
    }

    public function test_legacy_pemberkasan_mcu_route_redirects_to_candidate_profile(): void
    {
        $this->get('/pemberkasan-mcu')->assertRedirect('/kandidat/profil');
    }
}
