<?php

namespace Tests\Feature;

use App\Livewire\Karyawan\DaftarUjian;
use App\Livewire\Karyawan\PengerjaanUjian;
use App\Models\HasilUjian;
use App\Models\JawabanPeserta;
use App\Models\Karyawan;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class KaryawanExamLivewireTest extends TestCase
{
    protected Karyawan $karyawan;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::firstOrCreate(
            ['email' => 'karyawan.test@donlim.test'],
            ['name' => 'Karyawan Test', 'password' => Hash::make('password123')]
        );

        $this->karyawan = Karyawan::firstOrCreate(
            ['nik' => 'TEST001'],
            ['user_id' => $user->id, 'posisi' => 'Staff', 'departemen_id' => \App\Models\Departemen::first()?->id, 'role' => 'karyawan']
        );
    }

    public function test_karyawan_can_access_exam_portal(): void
    {
        $response = $this->actingAs($this->karyawan, 'karyawan')->get('/karyawan/ujian');

        $response->assertSuccessful();
        $response->assertSeeLivewire(DaftarUjian::class);
    }

    public function test_livewire_daftar_ujian_renders_properly(): void
    {
        Livewire::actingAs($this->karyawan, 'karyawan')
            ->test(DaftarUjian::class)
            ->assertStatus(200)
            ->assertSee('Portal Ujian Kompetensi CBT');
    }

    public function test_karyawan_can_access_dashboard_livewire(): void
    {
        $response = $this->actingAs($this->karyawan, 'karyawan')->get('/karyawan/dashboard');
        $response->assertSuccessful();
        $response->assertSeeLivewire(\App\Livewire\Karyawan\Dashboard::class);
    }

    public function test_karyawan_can_access_training_livewire(): void
    {
        $response = $this->actingAs($this->karyawan, 'karyawan')->get('/karyawan/training');
        $response->assertSuccessful();
        $response->assertSeeLivewire(\App\Livewire\Karyawan\PengajuanTraining::class);
    }

    public function test_cbt_livewire_component_answers_and_navigation(): void
    {
        // 1. Create a Soal
        $soal = Soal::create([
            'tipe' => 'pg',
            'pertanyaan' => 'Berapa hasil 5 + 5?',
            'kategori' => 'Matematika Dasar',
            'opsi' => ['5', '10', '15', '20'],
            'jawaban_index' => 1,
        ]);

        // 2. Create an active Ujian
        $ujian = Ujian::create([
            'nama_ujian' => 'Ujian Livewire Test',
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 60,
        ]);
        $ujian->soal()->attach($soal->id);

        // 3. Create HasilUjian
        $hasilUjian = HasilUjian::create([
            'ujian_id' => $ujian->id,
            'karyawan_id' => $this->karyawan->id,
            'status' => 'berlangsung',
            'waktu_mulai' => now(),
        ]);

        $jawaban = JawabanPeserta::create([
            'hasil_ujian_id' => $hasilUjian->id,
            'soal_id' => $soal->id,
            'tipe' => 'pg',
            'urutan' => 1,
            'urutan_opsi' => [0, 1, 2, 3],
        ]);

        // 4. Test Livewire CBT component
        Livewire::actingAs($this->karyawan, 'karyawan')
            ->test(PengerjaanUjian::class, ['hasilUjian' => $hasilUjian])
            ->assertStatus(200)
            ->assertSee('Berapa hasil 5 + 5?')
            // Select option index 1 (answer: 10)
            ->call('pilihOpsi', $jawaban->id, 1)
            ->call('pindahSoal', 0)
            ->assertSet('currentIndex', 0);

        // Verify DB updated
        $this->assertEquals(1, $jawaban->fresh()->jawaban_index);

        // Selesaikan ujian
        Livewire::actingAs($this->karyawan, 'karyawan')
            ->test(PengerjaanUjian::class, ['hasilUjian' => $hasilUjian])
            ->call('selesaikanUjian')
            ->assertRedirect(route('karyawan.ujian.hasil', $hasilUjian));

        $this->assertEquals('selesai_dinilai', $hasilUjian->fresh()->status);
        $this->assertEquals(100.0, (float) $hasilUjian->fresh()->nilai_total);
    }

    public function test_cbt_livewire_component_auto_generates_questions_if_not_present(): void
    {
        $soal = Soal::create([
            'tipe' => 'pg',
            'pertanyaan' => 'Pertanyaan Auto Heal Test?',
            'kategori' => 'K3',
            'opsi' => ['Ya', 'Tidak'],
            'jawaban_index' => 0,
        ]);

        $ujian = Ujian::create([
            'nama_ujian' => 'Ujian Auto Heal Test',
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 60,
        ]);
        $ujian->soal()->attach($soal->id);

        // Created without pre-generated jawaban_peserta
        $hasilUjian = HasilUjian::create([
            'ujian_id' => $ujian->id,
            'karyawan_id' => $this->karyawan->id,
            'status' => 'berlangsung',
            'waktu_mulai' => now(),
        ]);

        $this->assertEquals(0, $hasilUjian->jawaban()->count());

        Livewire::actingAs($this->karyawan, 'karyawan')
            ->test(PengerjaanUjian::class, ['hasilUjian' => $hasilUjian])
            ->assertStatus(200)
            ->assertSee('Pertanyaan Auto Heal Test?');

        $this->assertEquals(1, $hasilUjian->fresh()->jawaban()->count());
    }

    public function test_karyawan_prompted_for_token_modal_and_validates_token(): void
    {
        $soal = Soal::create([
            'tipe' => 'pg',
            'pertanyaan' => 'Soal Token CBT?',
            'kategori' => 'Umum',
            'opsi' => ['A', 'B'],
            'jawaban_index' => 0,
        ]);

        $ujian = Ujian::create([
            'nama_ujian' => 'Ujian Token Livewire Test',
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 45,
            'passing_grade' => 75,
        ]);
        $ujian->soal()->attach($soal->id);

        $uniqueToken = 'TEST' . rand(1000, 9999);

        $tokenRecord = \App\Models\UjianToken::create([
            'ujian_id' => $ujian->id,
            'token' => $uniqueToken,
            'is_active' => true,
            'kuota_penggunaan' => 10,
            'jumlah_digunakan' => 0,
        ]);

        // 1. Test buka modal token
        $test = Livewire::actingAs($this->karyawan, 'karyawan')
            ->test(DaftarUjian::class)
            ->call('bukaModalToken', $ujian->id)
            ->assertSet('modalTokenOpen', true)
            ->assertSet('selectedUjianId', $ujian->id)
            ->assertSee('Konfirmasi Token Ujian')
            // 2. Submit token kosong
            ->set('tokenInput', '')
            ->call('submitToken')
            ->assertSet('modalTokenOpen', true);
        $this->assertNotEmpty($test->get('tokenError'));

        // 3. Submit token salah
        $test->set('tokenInput', 'WRONGTOKEN999')
            ->call('submitToken')
            ->assertSet('modalTokenOpen', true);
        $this->assertNotEmpty($test->get('tokenError'));

        // 4. Submit token valid
        $test->set('tokenInput', strtolower($uniqueToken))
            ->call('submitToken')
            ->assertRedirect();

        // 5. Verify database: jumlah_digunakan naik & HasilUjian terbentuk
        $this->assertEquals(1, $tokenRecord->fresh()->jumlah_digunakan);
        $this->assertDatabaseHas('hasil_ujians', [
            'ujian_id' => $ujian->id,
            'karyawan_id' => $this->karyawan->id,
            'status' => 'berlangsung',
        ]);
    }

    public function test_daftar_ujian_only_displays_exams_targeted_for_authenticated_employee(): void
    {
        $soal = Soal::create([
            'tipe' => 'pg',
            'pertanyaan' => 'Soal Ujian Target Karyawan?',
            'kategori' => 'Umum',
            'opsi' => ['A', 'B'],
            'jawaban_index' => 0,
        ]);

        // 1. Regular employee (e.g. Operator)
        $userA = User::factory()->create(['name' => 'Karyawan Operator']);
        $karyawanA = Karyawan::create([
            'user_id' => $userA->id,
            'nik' => 'KRY' . rand(10000, 99999),
            'posisi' => 'Operator',
            'role' => 'karyawan',
        ]);

        // 2. Another employee
        $userB = User::factory()->create(['name' => 'Karyawan Lain']);
        $karyawanB = Karyawan::create([
            'user_id' => $userB->id,
            'nik' => 'KRY' . rand(10000, 99999),
            'posisi' => 'Staff Accounting',
            'role' => 'karyawan',
        ]);

        // Exam specifically for Karyawan A
        $ujianA = Ujian::create([
            'nama_ujian' => 'Ujian Khusus Karyawan A ' . rand(100, 999),
            'jenis' => 'perorangan',
            'karyawan_id' => $karyawanA->id,
            'durasi_menit' => 30,
        ]);
        $ujianA->soal()->attach($soal->id, ['bobot' => 100]);

        // Exam specifically for Karyawan B
        $ujianB = Ujian::create([
            'nama_ujian' => 'Ujian Khusus Karyawan B ' . rand(100, 999),
            'jenis' => 'perorangan',
            'karyawan_id' => $karyawanB->id,
            'durasi_menit' => 30,
        ]);
        $ujianB->soal()->attach($soal->id, ['bobot' => 100]);

        // Mass exam for Karyawan Baru
        $ujianBaru = Ujian::create([
            'nama_ujian' => 'Ujian Orientasi Karyawan Baru ' . rand(100, 999),
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 30,
        ]);
        $ujianBaru->soal()->attach($soal->id, ['bobot' => 100]);

        // When Karyawan A logs in, they only see their own exam, not B's and not Karyawan Baru
        Livewire::actingAs($karyawanA, 'karyawan')
            ->test(DaftarUjian::class)
            ->assertSee($ujianA->nama_ujian)
            ->assertDontSee($ujianB->nama_ujian)
            ->assertDontSee($ujianBaru->nama_ujian);

        // When Karyawan Baru logs in, they see Karyawan Baru exam
        $userBaru = User::factory()->create(['name' => 'Karyawan Baru Saja Masuk']);
        $karyawanBaru = Karyawan::create([
            'user_id' => $userBaru->id,
            'nik' => 'KRY' . rand(10000, 99999),
            'posisi' => 'Karyawan Baru',
            'role' => 'karyawan',
        ]);

        Livewire::actingAs($karyawanBaru, 'karyawan')
            ->test(DaftarUjian::class)
            ->assertSee($ujianBaru->nama_ujian)
            ->assertDontSee($ujianA->nama_ujian)
            ->assertDontSee($ujianB->nama_ujian);
    }

    public function test_adjacent_uraian_soal_inputs_do_not_leak_into_each_other(): void
    {
        $soalUr1 = Soal::create([
            'tipe' => 'ur',
            'pertanyaan' => 'Uraikan visi misi Donlim nomor 1?',
            'kategori' => 'Orientasi',
        ]);

        $soalUr2 = Soal::create([
            'tipe' => 'ur',
            'pertanyaan' => 'Jelaskan kebijakan K3 perusahaan nomor 2?',
            'kategori' => 'K3',
        ]);

        $ujian = Ujian::create([
            'nama_ujian' => 'Ujian Dua Soal Uraian Berdampingan ' . rand(100, 999),
            'jenis' => 'perorangan',
            'karyawan_id' => $this->karyawan->id,
            'durasi_menit' => 60,
        ]);
        $ujian->soal()->attach($soalUr1->id, ['bobot' => 50]);
        $ujian->soal()->attach($soalUr2->id, ['bobot' => 50]);

        $hasil = HasilUjian::create([
            'ujian_id' => $ujian->id,
            'karyawan_id' => $this->karyawan->id,
            'status' => 'berlangsung',
            'waktu_mulai' => now(),
        ]);
        $hasil->generateJawabanPeserta();

        $jawaban1 = $hasil->jawaban()->where('soal_id', $soalUr1->id)->first();
        $jawaban2 = $hasil->jawaban()->where('soal_id', $soalUr2->id)->first();

        $test = Livewire::actingAs($this->karyawan, 'karyawan')
            ->test(PengerjaanUjian::class, ['hasilUjian' => $hasil])
            ->assertSet('currentIndex', 0)
            ->assertSet('teksUraian', '')
            // User mengisi jawaban soal uraian 1
            ->set('teksUraian', 'Jawaban Uraian Soal Pertama')
            // User berpindah ke soal uraian 2 yang berdampingan
            ->call('nextSoal')
            ->assertSet('currentIndex', 1)
            // Pastikan jawaban soal 1 TIDAK bocor ke input soal 2
            ->assertSet('teksUraian', '')
            // User mengisi jawaban soal uraian 2
            ->set('teksUraian', 'Jawaban Uraian Soal Kedua')
            // User kembali ke soal uraian 1
            ->call('prevSoal')
            ->assertSet('currentIndex', 0)
            // Pastikan jawaban soal 1 tetap utuh
            ->assertSet('teksUraian', 'Jawaban Uraian Soal Pertama');

        // Pastikan di database tersimpan secara independen
        $this->assertEquals('Jawaban Uraian Soal Pertama', $jawaban1->fresh()->jawaban_teks);
        $this->assertEquals('Jawaban Uraian Soal Kedua', $jawaban2->fresh()->jawaban_teks);
    }
}
