<?php

namespace Tests\Feature;

use App\Http\Controllers\CandidatePortalController;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CandidatePortalTest extends TestCase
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

    public function test_candidate_can_register_via_backend_api_and_access_dashboard(): void
    {
        Http::fake([
            'http://hr-backend.test/api/recruitment/kandidat/register' => Http::response([
                'data' => [
                    'id' => 42,
                    'name' => 'Rina Kartika',
                    'email' => 'rina@example.com',
                    'nik' => '3321012345678911',
                    'no_hp' => '081234567890',
                    'domisili' => '',
                    'pendidikan' => 'SMA/SMK',
                    'pengalaman' => '',
                    'role' => 'Kandidat',
                ],
            ], 201),
            'http://hr-backend.test/api/recruitment/candidate-overview*' => Http::response([
                'data' => [
                    'lamarans' => [
                        [
                            'id' => 1,
                            'kode_registrasi' => 'DLM-20261203-AAAAA',
                            'nik' => '3321012345678911',
                            'nama' => 'Rina Kartika',
                            'jabatan' => 'Staff QC',
                            'departemen' => 'Quality Control',
                            'lokasi' => 'JIPS Demak',
                            'status' => 'mcu',
                            'catatan_hr' => 'Silakan unggah berkas',
                            'tanggal_daftar' => '2026-12-03',
                        ],
                    ],
                    'pemberkasan_mcu' => null,
                    'riwayat_psikotes' => [],
                ],
            ], 200),
            'http://hr-backend.test/api/lowongans*' => Http::response([
                'data' => [
                    [
                        'id' => 10,
                        'jabatan' => 'Operator Produksi',
                        'departemen' => 'Produksi',
                        'lokasi' => 'JIPS Demak',
                        'status' => 'open',
                    ],
                ],
            ], 200),
            'http://hr-backend.test/api/departemens*' => Http::response([
                'data' => [
                    ['id' => 1, 'nama' => 'Produksi'],
                ],
            ], 200),
        ]);

        $this->post('/kandidat/daftar', [
            'name' => 'Rina Kartika',
            'nik' => '3321012345678911',
            'email' => 'rina@example.com',
            'no_hp' => '081234567890',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/kandidat')
            ->assertSessionHas(CandidatePortalController::SESSION_KEY.'.id', 42);

        $this->get('/kandidat')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('kandidat/dashboard')
                ->where('candidate.nik', '3321012345678911')
                ->has('lamarans', 1)
                ->where('lamarans.0.status', 'mcu')
                ->has('lowongans', 1)
                ->has('departemens', 1)
            );
    }

    public function test_candidate_can_apply_directly_inside_portal(): void
    {
        Http::fake([
            'http://hr-backend.test/api/lamarans' => Http::response([
                'data' => [
                    'id' => 99,
                    'kode_registrasi' => 'DLM-20261203-BBBBB',
                ],
            ], 201),
        ]);

        $this->withSession([
            CandidatePortalController::SESSION_KEY => [
                'id' => 42,
                'name' => 'Rina Kartika',
                'email' => 'rina@example.com',
                'nik' => '3321012345678911',
                'no_hp' => '081234567890',
                'domisili' => 'Demak',
                'pendidikan' => 'SMA/SMK',
                'pengalaman' => '',
                'role' => 'Kandidat',
            ],
        ])->from('/kandidat')
            ->post('/kandidat/lamar', [
                'lowongan_id' => 10,
                'posisi' => 'Operator Produksi',
                'pendidikan' => 'SMA/SMK',
                'domisili' => 'Demak',
                'persetujuan' => '1',
                'cv' => UploadedFile::fake()->create('cv.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect('/kandidat')
            ->assertSessionHas('lamaran_success.kode_registrasi', 'DLM-20261203-BBBBB');
    }

    public function test_candidate_can_login_via_backend_api_and_update_profile(): void
    {
        Http::fake([
            'http://hr-backend.test/api/recruitment/kandidat/login' => Http::response([
                'data' => [
                    'id' => 55,
                    'name' => 'Andi Pratama',
                    'email' => 'andi@example.com',
                    'nik' => '3321012345678922',
                    'no_hp' => '081299998888',
                    'domisili' => '',
                    'pendidikan' => 'SMA/SMK',
                    'pengalaman' => '',
                    'role' => 'Kandidat',
                ],
            ], 200),
            'http://hr-backend.test/api/recruitment/candidate-overview*' => Http::response([
                'data' => [
                    'lamarans' => [],
                    'pemberkasan_mcu' => [
                        'id' => 10,
                        'status_verifikasi_hr' => 'pending',
                        'uploaded_count' => 7,
                        'files' => [
                            'cv' => true,
                            'surat_lamaran' => true,
                            'ktp' => true,
                            'kk' => true,
                            'ijazah' => true,
                            'pas_foto' => true,
                            'skck' => true,
                            'npwp_bpjs' => false,
                        ],
                    ],
                    'riwayat_psikotes' => [],
                ],
            ], 200),
            'http://hr-backend.test/api/recruitment/kandidat/55' => Http::response([
                'data' => [
                    'id' => 55,
                    'name' => 'Andi Pratama Putra',
                    'email' => 'andi@example.com',
                    'nik' => '3321012345678922',
                    'no_hp' => '081299990000',
                    'domisili' => 'Demak',
                    'pendidikan' => 'S1 Teknik Industri',
                    'pengalaman' => '3 tahun manufaktur',
                    'role' => 'Kandidat',
                ],
            ], 200),
        ]);

        $this->post('/kandidat/masuk', [
            'identifier' => '3321012345678922',
            'password' => 'secret1234',
        ])->assertRedirect('/kandidat')
            ->assertSessionHas(CandidatePortalController::SESSION_KEY.'.id', 55);

        $this->from('/kandidat')->post('/kandidat/profil', [
            'name' => 'Andi Pratama Putra',
            'nik' => '3321012345678922',
            'no_hp' => '081299990000',
            'domisili' => 'Demak',
            'pendidikan' => 'S1 Teknik Industri',
            'pengalaman' => '3 tahun manufaktur',
        ])->assertRedirect('/kandidat')
            ->assertSessionHas('kandidat_profile_saved', true)
            ->assertSessionHas(CandidatePortalController::SESSION_KEY.'.domisili', 'Demak');
    }

    public function test_guest_is_redirected_to_candidate_login(): void
    {
        $this->get('/kandidat')->assertRedirect('/kandidat/masuk');
    }

    public function test_candidate_logout_clears_session_and_navbar_candidate_state(): void
    {
        $this->withSession([
            CandidatePortalController::SESSION_KEY => [
                'id' => 42,
                'name' => 'Akhie Pratama',
                'email' => 'akhie@example.com',
                'nik' => '3321012345678911',
                'no_hp' => '081234567890',
                'role' => 'Kandidat',
            ],
        ])->post('/kandidat/keluar')
            ->assertRedirect('/')
            ->assertSessionMissing(CandidatePortalController::SESSION_KEY);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.candidate', null)
            );
    }

    public function test_all_six_candidate_portal_pages_have_dedicated_urls(): void
    {
        Http::fake([
            'http://hr-backend.test/api/recruitment/candidate-overview*' => Http::response([
                'data' => [
                    'lamarans' => [],
                    'pemberkasan_mcu' => null,
                    'riwayat_psikotes' => [],
                ],
            ], 200),
            'http://hr-backend.test/api/lowongans*' => Http::response(['data' => []], 200),
            'http://hr-backend.test/api/departemens*' => Http::response(['data' => []], 200),
        ]);

        $routes = [
            '/kandidat' => 'kandidat/dashboard',
            '/kandidat/lamaran' => 'kandidat/lamaran',
            '/kandidat/lowongan' => 'kandidat/lowongan',
            '/kandidat/psikotes' => 'kandidat/psikotes',
            '/kandidat/profil' => 'kandidat/profil',
        ];

        foreach (array_keys($routes) as $url) {
            $this->get($url)->assertRedirect('/kandidat/masuk');
        }

        $this->get('/kandidat/pemberkasan')->assertRedirect('/kandidat/profil');

        foreach ($routes as $url => $component) {
            $this->withSession([
                CandidatePortalController::SESSION_KEY => [
                    'id' => 42,
                    'name' => 'Rina Kartika',
                    'email' => 'rina@example.com',
                    'nik' => '3321012345678911',
                    'no_hp' => '081234567890',
                ],
            ])->get($url)
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page->component($component));
        }
    }
}
