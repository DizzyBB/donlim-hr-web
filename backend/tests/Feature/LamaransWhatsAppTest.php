<?php

namespace Tests\Feature;

use App\Filament\Resources\Lamarans\Pages\ListLamarans;
use App\Models\Lamaran;
use App\Models\Ujian;
use App\Models\UjianToken;
use App\Models\User;
use App\Support\WhatsAppHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LamaransWhatsAppTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);

        $this->admin = User::firstOrCreate(
            ['email' => 'admin_lamaran_wa@donlim.test'],
            [
                'name' => 'Admin Lamaran WA',
                'password' => bcrypt('password123'),
            ]
        );

        if (! $this->admin->hasRole('Super Admin')) {
            $this->admin->assignRole('Super Admin');
        }
    }

    public function test_whatsapp_helper_normalizes_indonesian_phone_numbers(): void
    {
        $this->assertSame('6281234567890', WhatsAppHelper::normalizePhone('0812-3456-7890'));
        $this->assertSame('6281234567890', WhatsAppHelper::normalizePhone('+62 812 3456 7890'));
        $this->assertNull(WhatsAppHelper::normalizePhone(''));
    }

    public function test_admin_can_send_psikotes_token_and_result_via_whatsapp_actions(): void
    {
        $ujian = Ujian::create([
            'nama_ujian' => 'Tes Logika Dasar',
            'durasi_menit' => 30,
        ]);

        $token = UjianToken::create([
            'ujian_id' => $ujian->id,
            'token' => 'DLM-TEST-9999',
            'is_active' => true,
        ]);

        $psikotesLamaran = Lamaran::create([
            'kode_registrasi' => 'REG-PSI-01',
            'nama_lengkap' => 'Budi Santoso',
            'nik' => '3321000000000001',
            'email' => 'budi@donlim.test',
            'no_hp' => '081234567890',
            'domisili' => 'Demak',
            'pendidikan' => 'SMA/SMK',
            'posisi' => 'Operator Produksi',
            'status' => 'psikotes',
        ]);

        $acceptedLamaran = Lamaran::create([
            'kode_registrasi' => 'REG-ACC-01',
            'nama_lengkap' => 'Siti Aminah',
            'nik' => '3321000000000002',
            'email' => 'siti@donlim.test',
            'no_hp' => '081298765432',
            'domisili' => 'Semarang',
            'pendidikan' => 'D3',
            'posisi' => 'QC Inspector',
            'status' => 'accepted',
            'catatan_hr' => 'Hadir Senin pukul 08:00 WIB',
        ]);

        $rejectedLamaran = Lamaran::create([
            'kode_registrasi' => 'REG-REJ-01',
            'nama_lengkap' => 'Joko Susilo',
            'nik' => '3321000000000003',
            'email' => 'joko@donlim.test',
            'no_hp' => '081300001111',
            'domisili' => 'Kudus',
            'pendidikan' => 'SMA/SMK',
            'posisi' => 'Staff Gudang',
            'status' => 'rejected',
        ]);

        $interviewLamaran = Lamaran::create([
            'kode_registrasi' => 'REG-INT-01',
            'nama_lengkap' => 'Rina Wati',
            'nik' => '3321000000000004',
            'email' => 'rina@donlim.test',
            'no_hp' => '081311112222',
            'domisili' => 'Demak',
            'pendidikan' => 'D3',
            'posisi' => 'Admin HR',
            'status' => 'interview',
            'catatan_hr' => 'Senin 10:00 WIB di Ruang Meeting',
        ]);

        $mcuLamaran = Lamaran::create([
            'kode_registrasi' => 'REG-MCU-01',
            'nama_lengkap' => 'Dewi Sartika',
            'nik' => '3321000000000005',
            'email' => 'dewi.mcu@donlim.test',
            'no_hp' => '081322223333',
            'domisili' => 'Demak',
            'pendidikan' => 'SMA/SMK',
            'posisi' => 'Operator Produksi',
            'status' => 'mcu',
            'catatan_hr' => 'Selasa 08:00 WIB di Klinik Mitra',
        ]);

        $this->actingAs($this->admin);

        Livewire::test(ListLamarans::class)
            ->assertTableActionVisible('sendPsikotesWa', $psikotesLamaran)
            ->assertTableActionHidden('sendPsikotesWa', $acceptedLamaran)
            ->assertTableActionVisible('sendInterviewWa', $interviewLamaran)
            ->assertTableActionHidden('sendInterviewWa', $psikotesLamaran)
            ->assertTableActionVisible('sendMcuWa', $mcuLamaran)
            ->assertTableActionHidden('sendMcuWa', $psikotesLamaran)
            ->assertTableActionVisible('sendResultWa', $acceptedLamaran)
            ->assertTableActionVisible('sendResultWa', $rejectedLamaran)
            ->assertTableActionHidden('sendResultWa', $psikotesLamaran)
            ->callTableAction('sendPsikotesWa', $psikotesLamaran, [
                'ujian_token_id' => $token->id,
                'message' => 'Token: DLM-TEST-9999',
            ])
            ->assertHasNoTableActionErrors()
            ->callTableAction('sendInterviewWa', $interviewLamaran, [
                'message' => 'Undangan Interview Senin 10:00 WIB',
            ])
            ->assertHasNoTableActionErrors()
            ->callTableAction('sendMcuWa', $mcuLamaran, [
                'message' => 'Info MCU Selasa 08:00 WIB',
            ])
            ->assertHasNoTableActionErrors()
            ->callTableAction('sendResultWa', $acceptedLamaran, [
                'message' => 'Selamat Anda diterima!',
            ])
            ->assertHasNoTableActionErrors()
            ->callTableAction('sendResultWa', $rejectedLamaran, [
                'message' => 'Mohon maaf Anda belum lolos.',
            ])
            ->assertHasNoTableActionErrors();
    }
}
