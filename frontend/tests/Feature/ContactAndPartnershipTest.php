<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ContactAndPartnershipTest extends TestCase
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

    public function test_contact_form_submits_to_hr_backend_and_flashes_success(): void
    {
        Http::fake([
            'http://hr-backend.test/api/pesan-kontaks' => Http::response([
                'data' => [
                    'id' => 11,
                    'kode_inquiry' => 'INQ-20261204-XYZ12',
                    'nama' => 'Budi Santoso',
                    'email' => 'budi@example.com',
                    'status' => 'baru',
                ],
            ], 201),
        ]);

        $this->from('/#kontak')
            ->post('/kontak', [
                'nama' => 'Budi Santoso',
                'perusahaan' => 'PT Maju Bersama',
                'email' => 'budi@example.com',
                'telepon' => '081234567890',
                'topik' => 'b2b-oem',
                'pesan' => 'Mohon informasi terkait kerja sama manufaktur di Demak.',
            ])
            ->assertRedirect('/#kontak')
            ->assertSessionHas('kontak_success.kode_inquiry', 'INQ-20261204-XYZ12');

        Http::assertSent(fn ($request) => $request->url() === 'http://hr-backend.test/api/pesan-kontaks'
            && $request['nama'] === 'Budi Santoso'
            && $request['email'] === 'budi@example.com'
            && $request['topik'] === 'b2b-oem'
        );
    }

    public function test_contact_form_validates_required_fields(): void
    {
        $this->from('/#kontak')
            ->post('/kontak', [
                'nama' => '',
                'email' => 'bukan-email',
                'pesan' => 'pendek',
            ])
            ->assertRedirect('/#kontak')
            ->assertSessionHasErrors(['nama', 'email', 'pesan']);
    }

    public function test_campus_partnership_proposal_submits_with_file_and_flashes_kode(): void
    {
        Http::fake([
            'http://hr-backend.test/api/proposal-kemitraans' => Http::response([
                'data' => [
                    'id' => 7,
                    'kode_proposal' => 'KMP-20261204-ABCDE',
                    'nama_kampus' => 'Universitas Diponegoro',
                    'status' => 'baru',
                ],
            ], 201),
        ]);

        $file = UploadedFile::fake()->create('proposal-kemitraan.pdf', 300, 'application/pdf');

        $this->from('/kemitraan-kampus')
            ->post('/kemitraan-kampus/proposal', [
                'nama_kampus' => 'Universitas Diponegoro',
                'nama_pic' => 'Dr. Siti Aminah',
                'jabatan_pic' => 'Kepala CDC',
                'email' => 'cdc@undip.ac.id',
                'no_hp' => '081298765432',
                'jenis_program' => 'campus_hiring',
                'deskripsi_program' => 'Rencana pelaksanaan campus hiring untuk lulusan teknik semester ini.',
                'proposal_file' => $file,
            ])
            ->assertRedirect('/kemitraan-kampus')
            ->assertSessionHas('proposal_kemitraan_success.kode_proposal', 'KMP-20261204-ABCDE')
            ->assertSessionHas('proposal_kemitraan_success.nama_kampus', 'Universitas Diponegoro');

        Http::assertSent(fn ($request) => $request->url() === 'http://hr-backend.test/api/proposal-kemitraans'
            && $request->isMultipart()
        );
    }

    public function test_campus_partnership_proposal_validates_required_fields(): void
    {
        $this->from('/kemitraan-kampus')
            ->post('/kemitraan-kampus/proposal', [
                'nama_kampus' => '',
                'nama_pic' => '',
                'email' => 'salah',
                'no_hp' => '',
                'jenis_program' => '',
                'deskripsi_program' => 'kurang',
            ])
            ->assertRedirect('/kemitraan-kampus')
            ->assertSessionHasErrors([
                'nama_kampus',
                'nama_pic',
                'email',
                'no_hp',
                'jenis_program',
                'deskripsi_program',
            ]);
    }

    public function test_campus_partnership_status_can_be_checked_by_code_or_email_without_leaking_private_fields(): void
    {
        Http::fake([
            'http://hr-backend.test/api/proposal-kemitraans*kode_proposal=KMP-20261204-ABCDE*' => Http::response([
                'data' => [
                    [
                        'id' => 7,
                        'kode_proposal' => 'KMP-20261204-ABCDE',
                        'nama_kampus' => 'Universitas Diponegoro',
                        'nama_pic' => 'Dr. Siti Aminah',
                        'email' => 'cdc@undip.ac.id',
                        'no_hp' => '081298765432',
                        'jenis_program' => 'campus_hiring',
                        'proposal_path' => 'proposal-kemitraan/secret.pdf',
                        'status' => 'direview',
                        'catatan_hr' => 'Tim HR sedang menjadwalkan meeting online.',
                        'created_at' => '2026-12-04T01:00:00Z',
                    ],
                ],
            ], 200),
            'http://hr-backend.test/api/proposal-kemitraans*email=cdc%40undip.ac.id*' => Http::response([
                'data' => [
                    [
                        'id' => 7,
                        'kode_proposal' => 'KMP-20261204-ABCDE',
                        'nama_kampus' => 'Universitas Diponegoro',
                        'no_hp' => '081298765432',
                        'jenis_program' => 'campus_hiring',
                        'proposal_path' => 'proposal-kemitraan/secret.pdf',
                        'status' => 'disetujui',
                        'catatan_hr' => null,
                        'created_at' => '2026-12-04T01:00:00Z',
                    ],
                ],
            ], 200),
        ]);

        $this->get('/kemitraan-kampus?q=kmp-20261204-abcde')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('recruitment/kemitraan-kampus')
                ->where('statusLookup.mode', 'kode')
                ->has('statusLookup.items', 1)
                ->where('statusLookup.items.0.kode_proposal', 'KMP-20261204-ABCDE')
                ->where('statusLookup.items.0.status', 'direview')
                ->where('statusLookup.items.0.has_proposal_file', true)
                ->missing('statusLookup.items.0.no_hp')
                ->missing('statusLookup.items.0.proposal_path')
            );

        $this->get('/kemitraan-kampus?q=CDC@undip.ac.id')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('recruitment/kemitraan-kampus')
                ->where('statusLookup.mode', 'email')
                ->has('statusLookup.items', 1)
                ->where('statusLookup.items.0.status', 'disetujui')
                ->missing('statusLookup.items.0.no_hp')
                ->missing('statusLookup.items.0.proposal_path')
            );
    }

    public function test_inquiry_status_can_be_checked_by_code_or_email_without_leaking_private_fields(): void
    {
        Http::fake([
            'http://hr-backend.test/api/pesan-kontaks*kode_inquiry=INQ-20261204-XYZ12*' => Http::response([
                'data' => [
                    [
                        'id' => 11,
                        'kode_inquiry' => 'INQ-20261204-XYZ12',
                        'nama' => 'Budi Santoso',
                        'perusahaan' => 'PT Maju Bersama',
                        'email' => 'budi@example.com',
                        'telepon' => '081234567890',
                        'topik' => 'b2b-oem',
                        'pesan' => 'Pesan rahasia perusahaan.',
                        'status' => 'diproses',
                        'catatan_admin' => 'Tim sales sedang menyiapkan penawaran.',
                        'created_at' => '2026-12-04T01:30:00Z',
                    ],
                ],
            ], 200),
            'http://hr-backend.test/api/pesan-kontaks*email=budi%40example.com*' => Http::response([
                'data' => [
                    [
                        'id' => 11,
                        'kode_inquiry' => 'INQ-20261204-XYZ12',
                        'perusahaan' => 'PT Maju Bersama',
                        'telepon' => '081234567890',
                        'topik' => 'b2b-oem',
                        'pesan' => 'Pesan rahasia perusahaan.',
                        'status' => 'selesai',
                        'catatan_admin' => 'Sudah selesai ditindaklanjuti.',
                        'created_at' => '2026-12-04T01:30:00Z',
                    ],
                ],
            ], 200),
        ]);

        $this->getJson('/kontak/status?q=inq-20261204-xyz12')
            ->assertOk()
            ->assertJsonPath('mode', 'kode')
            ->assertJsonPath('items.0.kode_inquiry', 'INQ-20261204-XYZ12')
            ->assertJsonPath('items.0.status', 'diproses')
            ->assertJsonPath('items.0.catatan_admin', 'Tim sales sedang menyiapkan penawaran.')
            ->assertJsonMissingPath('items.0.telepon')
            ->assertJsonMissingPath('items.0.pesan')
            ->assertJsonMissingPath('items.0.email');

        $this->getJson('/kontak/status?q=BUDI@example.com')
            ->assertOk()
            ->assertJsonPath('mode', 'email')
            ->assertJsonPath('items.0.status', 'selesai')
            ->assertJsonMissingPath('items.0.telepon')
            ->assertJsonMissingPath('items.0.pesan');
    }
}
