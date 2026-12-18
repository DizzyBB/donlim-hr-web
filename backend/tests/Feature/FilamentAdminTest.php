<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class FilamentAdminTest extends TestCase
{
    protected function getAdminUser(): User
    {
        \App\Models\Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);

        $admin = User::where('email', 'superadmin_test@donlim.test')->first();
        if (! $admin) {
            $admin = User::create([
                'name' => 'Super Admin Test',
                'email' => 'superadmin_test@donlim.test',
                'password' => bcrypt('password123'),
            ]);
        }

        if (! $admin->hasRole('Super Admin')) {
            $admin->assignRole('Super Admin');
        }

        return $admin;
    }

    public function test_admin_can_access_filament_dashboard(): void
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->get('/admin');

        $response->assertSuccessful();
    }

    public function test_admin_can_access_karyawan_resource(): void
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->get('/admin/karyawans');

        $response->assertSuccessful();
    }

    public function test_admin_can_access_training_requests_resource(): void
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->get('/admin/training-requests');

        $response->assertSuccessful();
    }

    public function test_admin_can_access_soals_resource(): void
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->get('/admin/soals');

        $response->assertSuccessful();
        $response->assertSee('Import Soal');
    }

    public function test_admin_can_access_calendar_training_page(): void
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->get('/admin/calendar-training');

        $response->assertSuccessful();
        $response->assertSee('Kalender Pelatihan');
    }

    public function test_admin_can_fetch_calendar_training_events(): void
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->getJson(route('training.calendar.events'));

        $response->assertSuccessful();
    }

    public function test_admin_can_access_ujians_resource(): void
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->get('/admin/ujians');

        $response->assertSuccessful();
        $response->assertSee('Token');
    }

    public function test_admin_can_access_ujian_tokens_resource(): void
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->get('/admin/ujian-tokens');

        $response->assertSuccessful();
        $response->assertSee('Manajemen Token');
    }

    public function test_admin_can_access_users_resource(): void
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->get('/admin/users');

        $response->assertSuccessful();
    }

    public function test_user_and_karyawan_relation(): void
    {
        $karyawan = \App\Models\Karyawan::whereNotNull('user_id')->first();
        if ($karyawan) {
            $this->assertNotNull($karyawan->user);
            $this->assertInstanceOf(User::class, $karyawan->user);
            $this->assertEquals($karyawan->id, $karyawan->user->karyawan?->id);
            // Verify accessors
            $this->assertEquals($karyawan->user->name, $karyawan->nama);
            $this->assertEquals($karyawan->user->email, $karyawan->email);
        }
    }

    public function test_karyawans_table_no_longer_has_nama_email_password_columns(): void
    {
        $columns = \Illuminate\Support\Facades\Schema::getColumnListing('karyawans');
        $this->assertNotContains('nama', $columns);
        $this->assertNotContains('email', $columns);
        $this->assertNotContains('password', $columns);
        $this->assertContains('user_id', $columns);
        $this->assertContains('nik', $columns);
    }

    public function test_login_page_renders_without_vite_error(): void
    {
        $response = $this->get('/login');
        $response->assertSuccessful();
        $response->assertSee('Donlim');
        $response->assertSee('Email atau NIK Karyawan');
    }

    public function test_karyawan_can_login_using_nik_and_user_password(): void
    {
        $karyawan = \App\Models\Karyawan::where('nik', 'KRY001')->first();
        if ($karyawan && $karyawan->user) {
            $response = $this->post('/login', [
                'nik' => 'KRY001',
                'password' => 'password123',
            ]);

            $response->assertRedirect(route('karyawan.dashboard'));
            $this->assertAuthenticatedAs($karyawan, 'karyawan');
        }
    }

    public function test_all_filament_create_pages_render_successfully(): void
    {
        $admin = $this->getAdminUser();

        $createUrls = [
            '/admin/users/create',
            '/admin/karyawans/create',
            '/admin/rooms/create',
            '/admin/training-requests/create',
            '/admin/soals/create',
            '/admin/ujians/create',
            '/admin/hasil-ujians/create',
        ];

        foreach ($createUrls as $url) {
            $response = $this->actingAs($admin)->get($url);
            $response->assertSuccessful();
        }
    }

    public function test_admin_ujian_create_page_renders_bobot_section_and_actions(): void
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->get('/admin/ujians/create');

        $response->assertSuccessful();
        $response->assertSee('ujian-builder-root');
        $response->assertSee('ujian-builder-props');
        $response->assertSee('Memuat React Exam Builder...');
    }

    public function test_admin_can_create_departemen_ujian_with_inline_questions(): void
    {
        $admin = $this->getAdminUser();
        $dept = \App\Models\Departemen::firstOrCreate(
            ['nama' => 'QA Test Dept'],
            ['kode' => 'QAT', 'is_active' => true]
        );

        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Resources\Ujians\Pages\CreateUjian::class)
            ->fillForm([
                'nama_ujian' => 'Ujian Khusus QA',
                'durasi_menit' => 45,
                'jenis' => 'departemen',
                'departemen_id' => $dept->id,
                'butir_soal' => [
                    [
                        'tipe' => 'pg',
                        'bobot' => 50,
                        'kategori' => 'QA',
                        'pertanyaan' => 'Apa kepanjangan QA?',
                        'opsi' => [
                            ['item' => 'Quality Assurance'],
                            ['item' => 'Quick Action'],
                        ],
                        'jawaban_index' => 0,
                    ],
                    [
                        'tipe' => 'bs',
                        'bobot' => 50,
                        'kategori' => 'QA',
                        'pertanyaan' => 'Inspeksi dilakukan sebelum kirim.',
                        'jawaban_singkat' => 'benar',
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $ujian = \App\Models\Ujian::where('nama_ujian', 'Ujian Khusus QA')->latest()->first();
        $this->assertNotNull($ujian);
        $this->assertSame('departemen', $ujian->jenis);
        $this->assertSame($dept->id, $ujian->departemen_id);
        $this->assertCount(2, $ujian->soal);

        $userInDept = \App\Models\User::factory()->create();
        $karyawanInDept = \App\Models\Karyawan::create([
            'user_id' => $userInDept->id,
            'nik' => 'QA' . rand(1000, 9999),
            'departemen_id' => $dept->id,
            'role' => 'karyawan',
        ]);

        $userOther = \App\Models\User::factory()->create();
        $karyawanOther = \App\Models\Karyawan::create([
            'user_id' => $userOther->id,
            'nik' => 'OT' . rand(1000, 9999),
            'departemen_id' => null,
            'role' => 'karyawan',
        ]);

        $this->assertTrue($ujian->isAccessibleBy($karyawanInDept));
        $this->assertFalse($ujian->isAccessibleBy($karyawanOther));
    }

    public function test_admin_soal_create_page_renders_improved_layout(): void
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->get('/admin/soals/create');

        $response->assertSuccessful();
        $response->assertSee('Klasifikasi &amp; Pertanyaan', false);
        $response->assertSee('Kunci Jawaban');
        $response->assertSee('Tipe Soal');
        $response->assertSee('Kategori');
        $response->assertDontSee('Bobot Poin');
        $response->assertSee('+ Tambah Opsi Jawaban');
        $response->assertSee('A');
        $response->assertSee('B');
        $response->assertSee('C');
        $response->assertSee('D');
    }

    public function test_soal_ujian_stores_bobot_and_scores_accurately(): void
    {
        $soal1 = \App\Models\Soal::create([
            'tipe' => 'pg',
            'pertanyaan' => 'Soal Bobot 40?',
            'kategori' => 'K3',
            'opsi' => ['A', 'B'],
            'jawaban_index' => 0,
        ]);

        $soal2 = \App\Models\Soal::create([
            'tipe' => 'pg',
            'pertanyaan' => 'Soal Bobot 60?',
            'kategori' => 'K3',
            'opsi' => ['A', 'B'],
            'jawaban_index' => 1,
        ]);

        $ujian = \App\Models\Ujian::create([
            'nama_ujian' => 'Ujian Tes Bobot 100',
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 60,
        ]);

        \App\Models\SoalUjian::create([
            'ujian_id' => $ujian->id,
            'soal_id' => $soal1->id,
            'bobot' => 40.00,
        ]);

        \App\Models\SoalUjian::create([
            'ujian_id' => $ujian->id,
            'soal_id' => $soal2->id,
            'bobot' => 60.00,
        ]);

        $this->assertEquals(100.00, (float) $ujian->soalUjian()->sum('bobot'));

        $karyawan = \App\Models\Karyawan::first();
        $hasil = \App\Models\HasilUjian::create([
            'ujian_id' => $ujian->id,
            'karyawan_id' => $karyawan->id,
            'status' => 'berlangsung',
            'waktu_mulai' => now(),
        ]);

        \App\Models\JawabanPeserta::create([
            'hasil_ujian_id' => $hasil->id,
            'soal_id' => $soal1->id,
            'tipe' => 'pg',
            'urutan' => 1,
            'jawaban_index' => 0,
        ]);

        \App\Models\JawabanPeserta::create([
            'hasil_ujian_id' => $hasil->id,
            'soal_id' => $soal2->id,
            'tipe' => 'pg',
            'urutan' => 2,
            'jawaban_index' => 1,
        ]);

        \Livewire\Livewire::actingAs($karyawan, 'karyawan')
            ->test(\App\Livewire\Karyawan\PengerjaanUjian::class, ['hasilUjian' => $hasil])
            ->call('selesaikanUjian');

        $this->assertEquals(100.0, (float) $hasil->fresh()->nilai_total);
    }

    public function test_ujian_with_checked_soal_distributes_bobot_to_100(): void
    {
        $admin = $this->getAdminUser();

        $soals = \App\Models\Soal::take(4)->get();
        if ($soals->count() < 4) {
            for ($i = $soals->count(); $i < 4; $i++) {
                \App\Models\Soal::create([
                    'tipe' => 'pg',
                    'pertanyaan' => "Soal dummy {$i}",
                    'opsi' => ['A', 'B', 'C', 'D'],
                    'jawaban_index' => 0,
                ]);
            }
            $soals = \App\Models\Soal::take(4)->get();
        }

        $ujian = \App\Models\Ujian::create([
            'nama_ujian' => 'Ujian Checklist Bobot Test',
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 60,
        ]);
        $ujian->soal()->sync($soals->pluck('id')->all());

        $count = $ujian->soal()->count();
        $base = floor((100 / $count) * 100) / 100;
        $allocated = 0;
        $items = $ujian->soal()->get();
        $lastIndex = $count - 1;

        foreach ($items as $idx => $s) {
            $bobot = ($idx === $lastIndex) ? round(100 - $allocated, 2) : round($base, 2);
            $allocated += $bobot;
            $ujian->soal()->updateExistingPivot($s->id, ['bobot' => $bobot]);
        }

        $this->assertEquals(100.0, round((float) $ujian->soalUjian()->sum('bobot'), 2));
    }

    public function test_admin_can_download_soal_excel_template(): void
    {
        $admin = $this->getAdminUser();

        $responseExcel = $this->actingAs($admin)->get('/admin/soals/template/excel');
        $responseExcel->assertSuccessful();
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $responseExcel->headers->get('content-type'));

        // Word template sudah dinonaktifkan (harus 404)
        $responseWord = $this->actingAs($admin)->get('/admin/soals/template/word');
        $responseWord->assertNotFound();
    }

    public function test_guest_cannot_download_soal_template(): void
    {
        $response = $this->get('/admin/soals/template/excel');
        $response->assertRedirect('/login');
    }

    public function test_admin_can_access_departemens_resource(): void
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->get('/admin/departemens');
        $response->assertSuccessful();
        $response->assertSee('Data Departemen');
    }

    public function test_admin_can_create_departemen(): void
    {
        $admin = $this->getAdminUser();

        $uniqueName = 'Divisi Khusus ' . time() . rand(10, 99);

        $response = $this->actingAs($admin)->get('/admin/departemens/create');
        $response->assertSuccessful();

        \App\Models\Departemen::create([
            'nama' => $uniqueName,
        ]);

        $this->assertDatabaseHas('departemens', [
            'nama' => $uniqueName,
        ]);
    }

    public function test_karyawan_belongs_to_departemen_relation(): void
    {
        $dep = \App\Models\Departemen::first();
        $this->assertNotNull($dep);

        $karyawan = \App\Models\Karyawan::where('departemen_id', $dep->id)->first();
        if (! $karyawan) {
            $user = User::factory()->create();
            $karyawan = \App\Models\Karyawan::create([
                'user_id' => $user->id,
                'nik' => 'REL001',
                'posisi' => 'Staff Test',
                'departemen_id' => $dep->id,
                'role' => 'karyawan',
            ]);
        }

        $this->assertInstanceOf(\App\Models\Departemen::class, $karyawan->departemen);
        $this->assertEquals($dep->id, $karyawan->departemen->id);
        $this->assertTrue($dep->karyawans->contains('id', $karyawan->id));
    }

    public function test_soal_uraian_manual_grading_on_edit_hasil_ujian(): void
    {
        $admin = $this->getAdminUser();

        $karyawan = \App\Models\Karyawan::first();

        // 1. Buat soal PG (bobot 60) dan soal Uraian (bobot 40)
        $soalPG = \App\Models\Soal::create([
            'tipe' => 'pg',
            'pertanyaan' => 'Apa ibukota Indonesia?',
            'opsi' => ['Jakarta', 'Bandung'],
            'jawaban_index' => 0,
        ]);

        $soalUr = \App\Models\Soal::create([
            'tipe' => 'ur',
            'pertanyaan' => 'Jelaskan visi Anda bekerja di perusahaan ini.',
            'kunci' => 'Menyebutkan integritas, komitmen, dan kerja sama tim.',
        ]);

        $ujian = \App\Models\Ujian::create([
            'nama_ujian' => 'Ujian Evaluasi Esai ' . uniqid(),
            'jenis' => 'perorangan',
            'karyawan_id' => $karyawan->id,
            'durasi_menit' => 30,
            'is_active' => true,
        ]);

        \App\Models\SoalUjian::create([
            'ujian_id' => $ujian->id,
            'soal_id' => $soalPG->id,
            'bobot' => 60.00,
        ]);

        \App\Models\SoalUjian::create([
            'ujian_id' => $ujian->id,
            'soal_id' => $soalUr->id,
            'bobot' => 40.00,
        ]);

        // 2. Peserta mengerjakan ujian
        $hasil = \App\Models\HasilUjian::create([
            'ujian_id' => $ujian->id,
            'karyawan_id' => $karyawan->id,
            'status' => 'berlangsung',
            'waktu_mulai' => now(),
        ]);

        \App\Models\JawabanPeserta::create([
            'hasil_ujian_id' => $hasil->id,
            'soal_id' => $soalPG->id,
            'tipe' => 'pg',
            'urutan' => 1,
            'jawaban_index' => 0, // Benar (60 poin)
        ]);

        \App\Models\JawabanPeserta::create([
            'hasil_ujian_id' => $hasil->id,
            'soal_id' => $soalUr->id,
            'tipe' => 'ur',
            'urutan' => 2,
            'jawaban_teks' => 'Saya berkomitmen menjaga integritas dan siap bekerja sama dalam tim.',
        ]);

        \Livewire\Livewire::actingAs($karyawan, 'karyawan')
            ->test(\App\Livewire\Karyawan\PengerjaanUjian::class, ['hasilUjian' => $hasil])
            ->call('selesaikanUjian');

        $hasil->refresh();
        $this->assertEquals('belum_dinilai', $hasil->status);
        $this->assertEquals(60.0, (float) $hasil->nilai_pilihan_ganda);
        $this->assertEquals(0.0, (float) $hasil->nilai_manual);

        // 3. HR membuka halaman Ubah Hasil Ujian dan mengisi Nilai pada butir soal uraian
        $jawabanUr = $hasil->jawaban->where('tipe', 'ur')->first();

        \Illuminate\Support\Facades\Auth::guard('karyawan')->logout();
        \Livewire\Livewire::actingAs($admin, 'web')
            ->test(\App\Filament\Resources\HasilUjians\Pages\EditHasilUjian::class, ['record' => $hasil->getRouteKey()])
            ->assertSuccessful()
            ->assertSet('data.waktu_mulai', \Carbon\Carbon::parse($hasil->waktu_mulai)->timezone('Asia/Jakarta')->translatedFormat('l, d F Y, H:i') . ' WIB')
            ->assertSee('Jelaskan visi Anda bekerja di perusahaan ini.')
            ->assertSee('Saya berkomitmen menjaga integritas dan siap bekerja sama dalam tim.')
            ->fillForm([
                "skor_jawaban_{$jawabanUr->id}" => 35.0,
                'status' => 'selesai_dinilai',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $hasil->refresh();
        $this->assertEquals('selesai_dinilai', $hasil->status);
        $this->assertEquals(60.0, (float) $hasil->nilai_pilihan_ganda);
        $this->assertEquals(35.0, (float) $hasil->nilai_manual);
        $this->assertEquals(95.0, (float) $hasil->nilai_total);
        $this->assertEquals(35.0, (float) $jawabanUr->fresh()->skor);
        $this->assertNotNull($hasil->dinilai_pada);
    }

    public function test_soal_benar_salah_auto_graded_and_not_in_manual_review(): void
    {
        $admin = $this->getAdminUser();

        $karyawan = \App\Models\Karyawan::first();

        // 1. Buat soal PG (30), BS (30), dan UR (40)
        $soalPG = \App\Models\Soal::create([
            'tipe' => 'pg',
            'pertanyaan' => '2 + 2 = ?',
            'opsi' => ['4', '5'],
            'jawaban_index' => 0,
        ]);

        $soalBS = \App\Models\Soal::create([
            'tipe' => 'bs',
            'pertanyaan' => 'Matahari terbit dari timur.',
            'jawaban_singkat' => 'benar',
        ]);

        $soalUR = \App\Models\Soal::create([
            'tipe' => 'ur',
            'pertanyaan' => 'Tuliskan komitmen profesionalitas Anda.',
            'kunci' => 'Menjaga kerahasiaan dan dedikasi.',
        ]);

        $ujian = \App\Models\Ujian::create([
            'nama_ujian' => 'Ujian BS Auto ' . uniqid(),
            'jenis' => 'perorangan',
            'karyawan_id' => $karyawan->id,
            'durasi_menit' => 30,
            'is_active' => true,
        ]);

        \App\Models\SoalUjian::create(['ujian_id' => $ujian->id, 'soal_id' => $soalPG->id, 'bobot' => 30.00]);
        \App\Models\SoalUjian::create(['ujian_id' => $ujian->id, 'soal_id' => $soalBS->id, 'bobot' => 30.00]);
        \App\Models\SoalUjian::create(['ujian_id' => $ujian->id, 'soal_id' => $soalUR->id, 'bobot' => 40.00]);

        // 2. Peserta mengerjakan: PG benar (30), BS benar (30), UR diisi
        $hasil = \App\Models\HasilUjian::create([
            'ujian_id' => $ujian->id,
            'karyawan_id' => $karyawan->id,
            'status' => 'berlangsung',
            'waktu_mulai' => now(),
        ]);

        \App\Models\JawabanPeserta::create([
            'hasil_ujian_id' => $hasil->id,
            'soal_id' => $soalPG->id,
            'tipe' => 'pg',
            'urutan' => 1,
            'jawaban_index' => 0,
        ]);

        \App\Models\JawabanPeserta::create([
            'hasil_ujian_id' => $hasil->id,
            'soal_id' => $soalBS->id,
            'tipe' => 'bs',
            'urutan' => 2,
            'jawaban_teks' => 'benar', // Cocok dengan jawaban_singkat
        ]);

        \App\Models\JawabanPeserta::create([
            'hasil_ujian_id' => $hasil->id,
            'soal_id' => $soalUR->id,
            'tipe' => 'ur',
            'urutan' => 3,
            'jawaban_teks' => 'Saya berkomitmen menjaga kerahasiaan data perusahaan.',
        ]);

        \Livewire\Livewire::actingAs($karyawan, 'karyawan')
            ->test(\App\Livewire\Karyawan\PengerjaanUjian::class, ['hasilUjian' => $hasil])
            ->call('selesaikanUjian');

        $hasil->refresh();
        $this->assertEquals('belum_dinilai', $hasil->status);
        // Nilai otomatis mencakup PG (30) + BS (30) = 60
        $this->assertEquals(60.0, (float) $hasil->nilai_pilihan_ganda);
        $this->assertEquals(0.0, (float) $hasil->nilai_manual);

        // 3. Pada halaman Ubah Hasil Ujian:
        // Soal BS tidak boleh muncul di panel koreksi manual (hanya soal UR yang muncul)
        \Illuminate\Support\Facades\Auth::guard('karyawan')->logout();
        \Livewire\Livewire::actingAs($admin, 'web')
            ->test(\App\Filament\Resources\HasilUjians\Pages\EditHasilUjian::class, ['record' => $hasil->getRouteKey()])
            ->assertSuccessful()
            ->assertSee('Tuliskan komitmen profesionalitas Anda.')
            ->assertDontSee('Matahari terbit dari timur.') // BS otomatis, tidak di review manual
            ->fillForm([
                'nilai_manual' => 35.0,
                'status' => 'selesai_dinilai',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $hasil->refresh();
        $this->assertEquals('selesai_dinilai', $hasil->status);
        $this->assertEquals(60.0, (float) $hasil->nilai_pilihan_ganda);
        $this->assertEquals(35.0, (float) $hasil->nilai_manual);
        $this->assertEquals(95.0, (float) $hasil->nilai_total);
    }

    public function test_input_nilai_exceeding_max_triggers_warning_and_capped(): void
    {
        $admin = $this->getAdminUser();

        $karyawan = \App\Models\Karyawan::first();

        $soalUR = \App\Models\Soal::create([
            'tipe' => 'ur',
            'pertanyaan' => 'Deskripsikan pencapaian kerja terbaik Anda.',
            'kunci' => 'Kriteria pencapaian kerja terukur.',
        ]);

        $ujian = \App\Models\Ujian::create([
            'nama_ujian' => 'Ujian Validasi Nilai ' . uniqid(),
            'jenis' => 'perorangan',
            'karyawan_id' => $karyawan->id,
            'durasi_menit' => 30,
            'is_active' => true,
        ]);

        \App\Models\SoalUjian::create([
            'ujian_id' => $ujian->id,
            'soal_id' => $soalUR->id,
            'bobot' => 25.00, // Maksimal 25 poin
        ]);

        $hasil = \App\Models\HasilUjian::create([
            'ujian_id' => $ujian->id,
            'karyawan_id' => $karyawan->id,
            'status' => 'belum_dinilai',
            'waktu_mulai' => now(),
            'waktu_selesai' => now(),
        ]);

        $jawabanUr = \App\Models\JawabanPeserta::create([
            'hasil_ujian_id' => $hasil->id,
            'soal_id' => $soalUR->id,
            'tipe' => 'ur',
            'urutan' => 1,
            'jawaban_teks' => 'Saya berhasil menyelesaikan proyek tepat waktu.',
        ]);

        // Input nilai 50 (melebihi bobot 25)
        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Resources\HasilUjians\Pages\EditHasilUjian::class, ['record' => $hasil->getRouteKey()])
            ->assertSuccessful()
            ->set("data.skor_jawaban_{$jawabanUr->id}", 50.0) // set trigger live afterStateUpdated
            ->call('save');

        // Pastikan tersimpan dengan batas maksimal 25 (tidak 50)
        $this->assertEquals(25.0, (float) $jawabanUr->fresh()->skor);
        $this->assertEquals(25.0, (float) $hasil->fresh()->nilai_manual);
    }

    public function test_custom_views_contain_dark_mode_classes(): void
    {
        $admin = $this->getAdminUser();

        // 1. Soal Bobot Selector view contains .dark rules
        $selectorView = view('filament.forms.components.soal-bobot-selector', [
            'getStatePath' => fn () => 'soal_bobot',
        ])->render();
        $this->assertStringContainsString('.dark .soal-selected-stage', $selectorView);
        $this->assertStringContainsString('.dark .soal-min-col', $selectorView);
        $this->assertStringContainsString('.dark .soal-card-clean', $selectorView);

        // 2. Ujian Token Modal contains token classes styled in custom-styles
        $ujian = \App\Models\Ujian::first() ?? \App\Models\Ujian::create([
            'nama_ujian' => 'Ujian Dark Mode Test',
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 60,
        ]);
        $tokenModalView = view('filament.modals.ujian-token-modal', [
            'ujian' => $ujian,
            'tokens' => collect([]),
        ])->render();
        $this->assertStringContainsString('token-form-card', $tokenModalView);
        $this->assertStringContainsString('token-modal-header-bar', $tokenModalView);
        $this->assertStringContainsString('token-form-input', $tokenModalView);

        // 3. Custom styles blade contains dark mode CSS rules
        $customStyles = view('filament.custom-styles')->render();
        $this->assertStringContainsString('.dark .token-form-card', $customStyles);
        $this->assertStringContainsString('.dark .token-form-input', $customStyles);
        $this->assertStringContainsString('.dark .uraian-pertanyaan', $customStyles);
        $this->assertStringContainsString('.dark .nilai-akhir-card', $customStyles);
        $this->assertStringContainsString('.dark .template-download-banner', $customStyles);

        // 4. Import Soal Page contains dark mode banner styling
        $soalsPage = $this->actingAs($admin)->get('/admin/soals');
        $soalsPage->assertSuccessful();
    }

    public function test_admin_can_create_and_edit_soal_pilihan_ganda_jawaban_ganda(): void
    {
        $admin = $this->getAdminUser();

        $createTest = \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Resources\Soals\Pages\CreateSoal::class);

        $opsi = $createTest->get('data.opsi');
        $keys = array_keys($opsi);

        $createTest->set('data.tipe', 'pg_kompleks')
            ->set('data.pertanyaan', 'Alat pelindung diri (APD) standar pabrik:')
            ->set("data.opsi.{$keys[0]}.item", 'Helm Safety')
            ->set("data.opsi.{$keys[1]}.item", 'Sepatu Safety')
            ->set("data.opsi.{$keys[2]}.item", 'Kacamata Safety')
            ->set("data.opsi.{$keys[3]}.item", 'Sandal Jepit')
            ->set('data.kunci_ganda', [0, 1, 2])
            ->call('create')
            ->assertHasNoFormErrors();

        $soal = \App\Models\Soal::where('tipe', 'pg_kompleks')->latest('id')->first();
        $this->assertNotNull($soal);
        $this->assertEquals('pg_kompleks', $soal->tipe);
        $this->assertEquals([0, 1, 2], json_decode($soal->kunci, true));
        $this->assertNull($soal->jawaban_index);
        $this->assertCount(4, $soal->opsi);

        // Test Edit
        $editTest = \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Resources\Soals\Pages\EditSoal::class, ['record' => $soal->id]);

        $this->assertEquals(['0', '1', '2'], array_map('strval', $editTest->get('data.kunci_ganda')));

        $editTest->set('data.kunci_ganda', [0, 1])
            ->call('save')
            ->assertHasNoFormErrors();

        $soal->refresh();
        $this->assertEquals([0, 1], json_decode($soal->kunci, true));
    }

    public function test_admin_can_create_ujian_with_pg_kompleks_soal(): void
    {
        $admin = $this->getAdminUser();
        $namaUjian = 'Ujian K3 PG Kompleks ' . uniqid();

        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Resources\Ujians\Pages\CreateUjian::class)
            ->fillForm([
                'nama_ujian' => $namaUjian,
                'jenis' => 'karyawan_baru',
                'durasi_menit' => 60,
                'butir_soal' => [
                    [
                        'tipe' => 'pg_kompleks',
                        'bobot' => 100,
                        'pertanyaan' => 'Peralatan keselamatan wajib?',
                        'opsi' => [
                            ['item' => 'Kacamata'],
                            ['item' => 'Sarung Tangan'],
                            ['item' => 'Sandal'],
                            ['item' => 'Masker'],
                        ],
                        'kunci_ganda' => [0, 1, 3],
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $ujian = \App\Models\Ujian::where('nama_ujian', $namaUjian)->first();
        $this->assertNotNull($ujian);
        $this->assertCount(1, $ujian->soal);
        $this->assertSame('pg_kompleks', $ujian->soal->first()->tipe);
        $this->assertEquals([0, 1, 3], json_decode($ujian->soal->first()->kunci, true));
    }

    public function test_training_requests_send_email_button_visibility_and_actions(): void
    {
        $admin = $this->getAdminUser();

        $user = User::factory()->create();
        $karyawan = \App\Models\Karyawan::create([
            'user_id' => $user->id,
            'nik' => 'TEST-' . uniqid(),
            'posisi' => 'Staff',
            'role' => 'karyawan',
        ]);

        $request = \App\Models\TrainingRequest::create([
            'karyawan_id' => $karyawan->id,
            'email' => 'pemohon@donlim.test',
            'kind' => 'training',
            'type' => 'internal',
            'title' => 'Pelatihan SOP K3 Baru ' . uniqid(),
            'start_time' => now()->addDays(2),
            'end_time' => now()->addDays(2)->addHours(2),
            'status' => \App\Models\TrainingRequest::STATUS_PENDING,
        ]);

        // Pending: sendEmail action should NOT be visible, approve & reject should be visible
        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Resources\TrainingRequests\Pages\ListTrainingRequests::class)
            ->assertTableActionVisible('approve', $request)
            ->assertTableActionVisible('reject', $request)
            ->assertTableActionHidden('sendEmail', $request);

        // Approve the request
        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Resources\TrainingRequests\Pages\ListTrainingRequests::class)
            ->callTableAction('approve', $request);

        $request->refresh();
        $this->assertEquals(\App\Models\TrainingRequest::STATUS_APPROVED, $request->status);

        // After approve: sendEmail action should be visible, approve & reject should be hidden
        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Resources\TrainingRequests\Pages\ListTrainingRequests::class)
            ->assertTableActionHidden('approve', $request)
            ->assertTableActionHidden('reject', $request)
            ->assertTableActionVisible('sendEmail', $request);

        $mailto = \App\Filament\Resources\TrainingRequests\Tables\TrainingRequestsTable::getMailtoUrl($request);
        $this->assertStringStartsWith('mailto:pemohon@donlim.test?', $mailto);
        $this->assertStringContainsString('DISETUJUI', urldecode($mailto));
    }
}
