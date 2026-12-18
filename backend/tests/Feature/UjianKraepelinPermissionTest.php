<?php

namespace Tests\Feature;

use App\Filament\Resources\Ujians\Pages\CreateUjian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UjianKraepelinPermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);
    }

    public function test_kraepelin_button_prop_follows_create_kraepelin_ujians_permission(): void
    {
        $roleWithout = Role::create(['name' => 'Exam Creator Standard']);
        $roleWithout->givePermissionTo(['view_ujians', 'create_ujians']);

        $userWithout = User::factory()->create();
        $userWithout->assignRole($roleWithout);

        $this->actingAs($userWithout);
        Livewire::test(CreateUjian::class)
            ->assertOk()
            ->assertSee('"canCreateKraepelin":false', false);

        $this->postJson(route('admin.ujians-builder.store'), [
            'nama_ujian' => 'Tes Kraepelin Terlarang',
            'tipe_ujian' => 'kraepelin',
            'durasi_menit' => 30,
            'jenis' => 'karyawan_baru',
            'kraepelin_config' => [
                'jumlah_kolom' => 10,
                'angka_per_kolom' => 20,
                'detik_per_kolom' => 30,
                'arah' => 'bawah_ke_atas',
            ],
        ])->assertForbidden();

        $roleWith = Role::create(['name' => 'Exam Creator Kraepelin']);
        $roleWith->givePermissionTo(['view_ujians', 'create_ujians', 'create_kraepelin_ujians']);

        $userWith = User::factory()->create();
        $userWith->assignRole($roleWith);

        $this->actingAs($userWith);
        Livewire::test(CreateUjian::class)
            ->assertOk()
            ->assertSee('"canCreateKraepelin":true', false);
    }
}
