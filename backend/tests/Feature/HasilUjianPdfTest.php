<?php

namespace Tests\Feature;

use App\Models\Departemen;
use App\Models\HasilUjian;
use App\Models\JawabanPeserta;
use App\Models\Karyawan;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HasilUjianPdfTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Karyawan $karyawan;
    protected Ujian $ujian;
    protected HasilUjian $hasilUjian;

    protected function setUp(): void
    {
        parent::setUp();

        // Setup Admin User
        $this->admin = User::factory()->create([
            'email' => 'admin.pdf@donlim.com',
        ]);

        // Setup Departemen
        $dept = Departemen::firstOrCreate(
            ['nama' => 'HR Departemen Test'],
            [
                'kode' => 'HRT' . rand(10, 99),
                'deskripsi' => 'Divisi HR Test',
                'is_active' => true,
            ]
        );

        // Setup Karyawan
        $userKaryawan = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi.santoso@donlim.com',
        ]);

        $this->karyawan = Karyawan::create([
            'user_id' => $userKaryawan->id,
            'nik' => 'DLM-9901',
            'posisi' => 'Operator Produksi',
            'departemen_id' => $dept->id,
            'role' => 'karyawan',
        ]);

        // Setup Ujian
        $this->ujian = Ujian::create([
            'nama_ujian' => 'Ujian SOP Keselamatan Kerja',
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 45,
        ]);

        // Setup Soal
        $soal = Soal::create([
            'tipe' => 'pg',
            'pertanyaan' => 'Apa warna helm untuk pekerja safety?',
            'kategori' => 'K3',
            'opsi' => ['Merah', 'Putih', 'Kuning', 'Biru'],
            'jawaban_index' => 1,
        ]);

        $this->ujian->soal()->attach($soal->id, ['bobot' => 10]);

        // Setup Hasil Ujian
        $this->hasilUjian = HasilUjian::create([
            'ujian_id' => $this->ujian->id,
            'karyawan_id' => $this->karyawan->id,
            'status' => 'selesai_dinilai',
            'nilai_pilihan_ganda' => 85.00,
            'nilai_manual' => 0.00,
            'nilai_total' => 85.00,
            'waktu_mulai' => now()->subMinutes(30),
            'waktu_selesai' => now(),
            'dinilai_pada' => now(),
        ]);

        JawabanPeserta::create([
            'hasil_ujian_id' => $this->hasilUjian->id,
            'soal_id' => $soal->id,
            'tipe' => 'pg',
            'urutan' => 1,
            'urutan_opsi' => [0, 1, 2, 3],
            'jawaban_index' => 1,
            'benar' => true,
            'skor' => 10.00,
        ]);
    }

    public function test_admin_can_download_single_hasil_ujian_pdf(): void
    {
        $response = $this->actingAs($this->admin, 'web')
            ->get(route('admin.hasil-ujians.pdf', $this->hasilUjian));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('Hasil-Ujian-DLM-9901', $response->headers->get('Content-Disposition') ?? '');
    }

    public function test_admin_can_download_rekap_hasil_ujian_pdf(): void
    {
        $response = $this->actingAs($this->admin, 'web')
            ->get(route('admin.hasil-ujians.rekap-pdf'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('Rekap-Hasil-Ujian-CBT', $response->headers->get('Content-Disposition') ?? '');
    }

    public function test_admin_can_download_filtered_rekap_pdf(): void
    {
        $response = $this->actingAs($this->admin, 'web')
            ->get(route('admin.hasil-ujians.rekap-pdf', ['ids' => (string) $this->hasilUjian->id]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_karyawan_can_download_own_hasil_ujian_pdf(): void
    {
        $response = $this->actingAs($this->karyawan, 'karyawan')
            ->get(route('admin.hasil-ujians.pdf', $this->hasilUjian));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_karyawan_cannot_download_rekap_pdf(): void
    {
        $response = $this->actingAs($this->karyawan, 'karyawan')
            ->get(route('admin.hasil-ujians.rekap-pdf'));

        // Should redirect to login or be 403 because karyawan is not web guard
        $this->assertTrue(in_array($response->getStatusCode(), [302, 403]));
    }

    public function test_guest_cannot_download_pdf(): void
    {
        $response = $this->get(route('admin.hasil-ujians.pdf', $this->hasilUjian));
        $this->assertTrue(in_array($response->getStatusCode(), [302, 403]));
    }
}
