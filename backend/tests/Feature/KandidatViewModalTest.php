<?php

namespace Tests\Feature;

use App\Filament\Resources\Kandidats\Pages\ListKandidats;
use App\Filament\Resources\Lamarans\Pages\ListLamarans;
use App\Filament\Resources\PemberkasanMcus\Pages\ListPemberkasanMcus;
use App\Models\Kandidat;
use App\Models\Lamaran;
use App\Models\PemberkasanMcu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class KandidatViewModalTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);

        $this->admin = User::firstOrCreate(
            ['email' => 'admin_kandidat_view@donlim.test'],
            [
                'name' => 'Admin Kandidat View',
                'password' => bcrypt('password123'),
            ]
        );

        if (! $this->admin->hasRole('Super Admin')) {
            $this->admin->assignRole('Super Admin');
        }
    }

    public function test_admin_can_render_kandidats_page_and_open_react_view_modal(): void
    {
        $user = User::factory()->create([
            'name' => 'Dewi Lestari',
            'email' => 'dewi@donlim.test',
        ]);

        $kandidat = Kandidat::create([
            'user_id' => $user->id,
            'nik' => '3321000000000888',
            'no_hp' => '081234567899',
            'domisili' => 'Demak',
            'pendidikan' => 'D3',
            'pengalaman' => '2 tahun di Quality Control',
        ]);

        Lamaran::create([
            'kode_registrasi' => 'REG-KND-01',
            'nama_lengkap' => 'Dewi Lestari',
            'nik' => $kandidat->nik,
            'email' => $user->email,
            'no_hp' => $kandidat->no_hp,
            'domisili' => 'Demak',
            'pendidikan' => 'D3',
            'posisi' => 'QC Inspector',
            'status' => 'screening',
        ]);

        $this->actingAs($this->admin);

        $this->get('/admin/kandidats')->assertStatus(200);

        Livewire::test(ListKandidats::class)
            ->assertTableActionVisible('view', $kandidat)
            ->mountTableAction('view', $kandidat)
            ->assertHasNoErrors();
    }

    public function test_admin_can_render_pemberkasan_mcus_page_and_open_react_view_modal(): void
    {
        $mcu = PemberkasanMcu::create([
            'nik' => '3321000000000999',
            'nama_lengkap' => 'Ahmad Fauzi',
            'no_hp' => '081234560000',
            'status_verifikasi_hr' => 'pending',
            'catatan_hr' => 'Menunggu hasil lab',
        ]);

        $this->actingAs($this->admin);

        $this->get('/admin/pemberkasan-mcus')->assertStatus(200);

        Livewire::test(ListPemberkasanMcus::class)
            ->assertTableActionVisible('view', $mcu)
            ->mountTableAction('view', $mcu)
            ->assertHasNoErrors();
    }

    public function test_admin_can_render_lamarans_page_and_open_react_view_modal(): void
    {
        $lamaran = Lamaran::create([
            'kode_registrasi' => 'REG-VIEW-01',
            'nama_lengkap' => 'Rizky Pratama',
            'nik' => '3321000000000777',
            'email' => 'rizky@donlim.test',
            'no_hp' => '081234561111',
            'domisili' => 'Demak',
            'pendidikan' => 'SMA/SMK',
            'posisi' => 'Operator Produksi',
            'status' => 'psikotes',
        ]);

        $this->actingAs($this->admin);

        $this->get('/admin/lamarans')->assertStatus(200);

        Livewire::test(ListLamarans::class)
            ->assertTableActionVisible('view', $lamaran)
            ->mountTableAction('view', $lamaran)
            ->call('inlineUpdateFields', $lamaran->id, [
                'status' => 'accepted',
                'catatan_hr' => 'Besok masuk kerja',
            ])
            ->assertHasNoErrors();

        $this->assertDatabaseHas('lamarans', [
            'id' => $lamaran->id,
            'status' => 'accepted',
            'catatan_hr' => 'Besok masuk kerja',
        ]);
    }
}
