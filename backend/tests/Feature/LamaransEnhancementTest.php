<?php

namespace Tests\Feature;

use App\Filament\Resources\Lamarans\Pages\ListLamarans;
use App\Models\Blacklist;
use App\Models\Lamaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LamaransEnhancementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Super Admin');
    }

    public function test_list_lamarans_renders_stage_tabs_and_blacklist_flag(): void
    {
        Blacklist::create([
            'nik' => '3321000000000999',
            'nama' => 'Pelamar Blacklist',
            'kategori' => 'pelanggaran',
            'tipe' => 'permanen',
            'alasan' => 'Pelanggaran berat',
            'status' => 'aktif',
        ]);

        Lamaran::create([
            'kode_registrasi' => 'REG-TAB-01',
            'nama_lengkap' => 'Pelamar Blacklist',
            'nik' => '3321000000000999',
            'email' => 'bl@donlim.test',
            'no_hp' => '081234567890',
            'domisili' => 'Demak',
            'pendidikan' => 'SMA',
            'posisi' => 'Operator',
            'status' => 'submitted',
        ]);

        $this->actingAs($this->admin);

        Livewire::test(ListLamarans::class)
            ->assertOk()
            ->assertSee('Semua')
            ->assertSee('Submitted')
            ->assertSee('Screening')
            ->assertSee('Psikotes')
            ->assertSee('Interview')
            ->assertSee('MCU')
            ->assertSee('Diterima')
            ->assertSee('Ditolak')
            ->assertSee('Terdaftar Blacklist');
    }

    public function test_bulk_update_status_updates_selected_lamarans(): void
    {
        $l1 = Lamaran::create([
            'kode_registrasi' => 'REG-BLK-01',
            'nama_lengkap' => 'Pelamar Satu',
            'nik' => '3321000000000101',
            'email' => 'satu@donlim.test',
            'no_hp' => '081234567101',
            'domisili' => 'Demak',
            'pendidikan' => 'SMA',
            'posisi' => 'QC',
            'status' => 'submitted',
        ]);

        $l2 = Lamaran::create([
            'kode_registrasi' => 'REG-BLK-02',
            'nama_lengkap' => 'Pelamar Dua',
            'nik' => '3321000000000102',
            'email' => 'dua@donlim.test',
            'no_hp' => '081234567102',
            'domisili' => 'Semarang',
            'pendidikan' => 'D3',
            'posisi' => 'QC',
            'status' => 'submitted',
        ]);

        $this->actingAs($this->admin);

        Livewire::test(ListLamarans::class)
            ->callTableBulkAction('bulkUpdateStatus', [$l1, $l2], [
                'status' => 'screening',
                'catatan_hr' => 'Lolos seleksi administrasi',
            ])
            ->assertHasNoTableBulkActionErrors();

        $this->assertSame('screening', $l1->fresh()->status);
        $this->assertSame('Lolos seleksi administrasi', $l1->fresh()->catatan_hr);
        $this->assertSame('screening', $l2->fresh()->status);
        $this->assertSame('Lolos seleksi administrasi', $l2->fresh()->catatan_hr);
    }
}
