<?php

namespace Tests\Feature;

use App\Models\Departemen;
use App\Models\Posisi;
use App\Models\Kandidat;
use App\Models\Karyawan;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LamaranAcceptedToKaryawanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);
    }

    public function test_accepting_lamaran_automatically_creates_karyawan_with_generated_nik(): void
    {
        $departemen = Departemen::firstOrCreate(['nama' => 'Produksi']);
        $posisi = Posisi::firstOrCreate(['nama' => 'Operator Produksi']);

        $lowongan = Lowongan::create([
            'judul' => 'Operator Produksi Line A',
            'departemen_id' => $departemen->id,
            'posisi_id' => $posisi->id,
            'status' => 'open',
        ]);

        $user = User::factory()->create([
            'name' => 'Andi Wijaya',
            'email' => 'andi.wijaya@donlim.test',
        ]);

        Kandidat::create([
            'user_id' => $user->id,
            'nik' => '3321000000000123',
            'no_hp' => '081234567123',
            'domisili' => 'Demak',
            'pendidikan' => 'SMA',
        ]);

        $lamaran = Lamaran::create([
            'lowongan_id' => $lowongan->id,
            'posisi' => 'Operator Produksi',
            'nama_lengkap' => 'Andi Wijaya',
            'nik' => '3321000000000123',
            'no_hp' => '081234567123',
            'email' => 'andi.wijaya@donlim.test',
            'domisili' => 'Demak',
            'pendidikan' => 'SMA',
            'status' => 'mcu',
        ]);

        $this->assertSame(0, Karyawan::count());

        $lamaran->update(['status' => 'accepted']);

        $this->assertSame(1, Karyawan::count());
        $karyawan = Karyawan::first();

        $this->assertSame($user->id, $karyawan->user_id);
        $this->assertStringStartsWith('KRY', $karyawan->nik);
        $this->assertNotSame('3321000000000123', $karyawan->nik);
        $this->assertSame('Operator Produksi', $karyawan->posisi);
        $this->assertSame($departemen->id, $karyawan->departemen_id);
        $this->assertSame('karyawan', $karyawan->role);

        // Updating catatan_hr later must remain idempotent
        $lamaran->update(['catatan_hr' => 'Onboarding tanggal 10']);
        $this->assertSame(1, Karyawan::count());
    }

    public function test_accepting_lamaran_without_kandidat_account_creates_user_and_karyawan(): void
    {
        $lamaran = Lamaran::create([
            'posisi' => 'Staff QC',
            'nama_lengkap' => 'Sari Indah',
            'nik' => '3321000000000456',
            'no_hp' => '081234567456',
            'email' => 'sari.indah@donlim.test',
            'domisili' => 'Semarang',
            'pendidikan' => 'D3',
            'status' => 'submitted',
        ]);

        $lamaran->update(['status' => 'accepted']);

        $user = User::where('email', 'sari.indah@donlim.test')->first();
        $this->assertNotNull($user);
        $this->assertSame('Sari Indah', $user->name);

        $karyawan = Karyawan::where('user_id', $user->id)->first();
        $this->assertNotNull($karyawan);
        $this->assertStringStartsWith('KRY', $karyawan->nik);
        $this->assertSame('Staff QC', $karyawan->posisi);
    }
}
