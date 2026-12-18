<?php

namespace Tests\Feature;

use App\Filament\Resources\PemberkasanMcus\Pages\EditPemberkasanMcu;
use App\Filament\Resources\PemberkasanMcus\Pages\ListPemberkasanMcus;
use App\Models\PemberkasanMcu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PemberkasanMcuEditTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);

        $this->admin = User::firstOrCreate(
            ['email' => 'admin_pemberkasan_edit@donlim.test'],
            [
                'name' => 'Admin Pemberkasan',
                'password' => bcrypt('password123'),
            ]
        );

        if (! $this->admin->hasRole('Super Admin')) {
            $this->admin->assignRole('Super Admin');
        }
    }

    public function test_edit_pemberkasan_page_renders_react_editor_root_and_props(): void
    {
        $record = PemberkasanMcu::create([
            'nik' => '3321000000000111',
            'nama_lengkap' => 'Rina Kartika',
            'no_hp' => '081234567800',
            'jenis_kegiatan' => 'PEMBERKASAN_MCU',
            'status_verifikasi_hr' => 'pending',
        ]);

        $this->actingAs($this->admin);

        Livewire::test(EditPemberkasanMcu::class, ['record' => $record->getRouteKey()])
            ->assertOk()
            ->assertSee('pemberkasan-edit-root', false)
            ->assertSee('pemberkasan-edit-props', false)
            ->assertSee('Rina Kartika', false);
    }

    public function test_admin_can_update_pemberkasan_and_manage_files_via_react_endpoint(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('pemberkasan/old-ktp.pdf', 'old-ktp');

        $record = PemberkasanMcu::create([
            'nik' => '3321000000000222',
            'nama_lengkap' => 'Budi Santoso',
            'no_hp' => '081234567811',
            'jenis_kegiatan' => 'PEMBERKASAN_MCU',
            'status_verifikasi_hr' => 'pending',
            'ktp_path' => 'pemberkasan/old-ktp.pdf',
        ]);

        $newCv = UploadedFile::fake()->create('cv-baru.pdf', 120, 'application/pdf');

        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.pemberkasan-mcus-editor.update', $record), [
                'nik' => '3321000000000333',
                'nama_lengkap' => 'Budi Santoso Updated',
                'no_hp' => '081299988877',
                'status_verifikasi_hr' => 'verified',
                'keterangan_pemberkasan' => 'Siap MCU',
                'catatan_hr' => 'Jadwal MCU Senin 08.00',
                'cv_path' => $newCv,
                'remove_ktp_path' => '1',
            ]);

        $response->assertOk()
            ->assertJsonStructure(['message', 'documents', 'redirect']);

        $record->refresh();
        $this->assertSame('3321000000000333', $record->nik);
        $this->assertSame('Budi Santoso Updated', $record->nama_lengkap);
        $this->assertSame('verified', $record->status_verifikasi_hr);
        $this->assertSame('Jadwal MCU Senin 08.00', $record->catatan_hr);
        $this->assertNotNull($record->cv_path);
        $this->assertNull($record->ktp_path);

        Storage::disk('public')->assertExists($record->cv_path);
        Storage::disk('public')->assertMissing('pemberkasan/old-ktp.pdf');
    }

    public function test_react_endpoint_validates_nik_length(): void
    {
        $record = PemberkasanMcu::create([
            'nik' => '3321000000000444',
            'nama_lengkap' => 'Siti Aminah',
            'no_hp' => '081234567822',
            'jenis_kegiatan' => 'PEMBERKASAN_MCU',
            'status_verifikasi_hr' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.pemberkasan-mcus-editor.update', $record), [
                'nik' => '12345',
                'nama_lengkap' => 'Siti Aminah',
                'no_hp' => '081234567822',
                'status_verifikasi_hr' => 'pending',
            ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['nik']);
    }

    public function test_verify_only_user_can_upload_mcu_and_update_status_while_other_fields_stay_readonly(): void
    {
        Storage::fake('public');

        $role = \Spatie\Permission\Models\Role::create(['name' => 'MCU Verifier']);
        $role->givePermissionTo(['view_pemberkasan_mcus', 'verify_pemberkasan_mcus']);

        $verifier = User::factory()->create();
        $verifier->assignRole($role);

        $record = PemberkasanMcu::create([
            'nik' => '3321000000000555',
            'nama_lengkap' => 'Agus Salim',
            'no_hp' => '081234567833',
            'jenis_kegiatan' => 'PEMBERKASAN_MCU',
            'status_verifikasi_hr' => 'pending',
            'cv_path' => 'pemberkasan/original-cv.pdf',
        ]);

        $this->actingAs($verifier);

        Livewire::test(EditPemberkasanMcu::class, ['record' => $record->getRouteKey()])
            ->assertOk()
            ->assertSee('"canFullEdit":false', false);

        $mcuFile = UploadedFile::fake()->create('hasil-mcu.pdf', 150, 'application/pdf');
        $tamperedCv = UploadedFile::fake()->create('tampered-cv.pdf', 100, 'application/pdf');

        $response = $this->actingAs($verifier)
            ->postJson(route('admin.pemberkasan-mcus-editor.update', $record), [
                'nik' => '9999999999999999',
                'nama_lengkap' => 'Nama Diubah Paksa',
                'status_verifikasi_hr' => 'verified',
                'catatan_hr' => 'Hasil MCU Fit to Work',
                'mcu_file_path' => $mcuFile,
                'cv_path' => $tamperedCv,
            ]);

        $response->assertOk();

        $record->refresh();
        $this->assertSame('3321000000000555', $record->nik);
        $this->assertSame('Agus Salim', $record->nama_lengkap);
        $this->assertSame('pemberkasan/original-cv.pdf', $record->cv_path);
        $this->assertSame('verified', $record->status_verifikasi_hr);
        $this->assertSame('Hasil MCU Fit to Work', $record->catatan_hr);
        $this->assertNotNull($record->mcu_file_path);
        Storage::disk('public')->assertExists($record->mcu_file_path);
    }

    public function test_user_with_only_view_permission_cannot_update_pemberkasan(): void
    {
        $role = \Spatie\Permission\Models\Role::create(['name' => 'MCU Viewer']);
        $role->givePermissionTo('view_pemberkasan_mcus');

        $viewer = User::factory()->create();
        $viewer->assignRole($role);

        $record = PemberkasanMcu::create([
            'nik' => '3321000000000666',
            'nama_lengkap' => 'Dina Marlina',
            'no_hp' => '081234567844',
            'jenis_kegiatan' => 'PEMBERKASAN_MCU',
            'status_verifikasi_hr' => 'pending',
        ]);

        $this->actingAs($viewer)
            ->postJson(route('admin.pemberkasan-mcus-editor.update', $record), [
                'status_verifikasi_hr' => 'verified',
            ])
            ->assertForbidden();
    }

    public function test_verify_only_user_sees_upload_mcu_modal_action_instead_of_edit_action(): void
    {
        $role = \Spatie\Permission\Models\Role::create(['name' => 'MCU Modal Verifier']);
        $role->givePermissionTo(['view_pemberkasan_mcus', 'verify_pemberkasan_mcus']);

        $verifier = User::factory()->create();
        $verifier->assignRole($role);

        $record = PemberkasanMcu::create([
            'nik' => '3321000000000777',
            'nama_lengkap' => 'Rudi Hartono',
            'no_hp' => '081234567855',
            'jenis_kegiatan' => 'PEMBERKASAN_MCU',
            'status_verifikasi_hr' => 'pending',
        ]);

        $this->actingAs($verifier);

        Livewire::test(ListPemberkasanMcus::class)
            ->assertOk()
            ->assertTableActionVisible('uploadMcu', $record)
            ->assertTableActionHidden('edit', $record);
    }
}
