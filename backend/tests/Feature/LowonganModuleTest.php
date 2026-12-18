<?php

namespace Tests\Feature;

use App\Filament\Resources\Lowongans\Pages\CreateLowongan;
use App\Filament\Resources\Lowongans\Pages\ListLowongans;
use App\Models\Departemen;
use App\Models\Posisi;
use App\Models\Lowongan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

class LowonganModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Departemen $departemen;
    private Posisi $posisi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Super Admin');

        $this->departemen = Departemen::firstOrCreate(['nama' => 'Produksi']);
        $this->posisi = Posisi::firstOrCreate(['nama' => 'Operator Produksi']);
    }

    public function test_admin_panel_lowongan_crud_and_quick_status_actions_work(): void
    {
        $this->actingAs($this->admin);

        $this->get('/admin/lowongans')->assertSuccessful();
        $this->get('/admin/lowongans/create')->assertSuccessful();

        Livewire::test(CreateLowongan::class)
            ->fillForm([
                'judul' => 'Operator Assembly Line',
                'departemen_id' => $this->departemen->id,
                'posisi_id' => $this->posisi->id,
                'tipe' => 'full_time',
                'lokasi' => 'JIPS Demak, Jawa Tengah',
                'kuota' => 5,
                'status' => 'draft',
                'deskripsi' => 'Bertanggung jawab pada jalur perakitan.',
                'kualifikasi' => 'Minimal SMA/SMK.',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $lowongan = Lowongan::where('judul', 'Operator Assembly Line')->first();
        $this->assertNotNull($lowongan);
        $this->assertSame('operator-assembly-line', $lowongan->slug);
        $this->assertSame('draft', $lowongan->status);

        Livewire::test(ListLowongans::class)
            ->callTableAction('setOpen', $lowongan)
            ->assertHasNoTableActionErrors();

        $this->assertSame('open', $lowongan->fresh()->status);
    }

    public function test_api_lowongans_crud_filters_relations_and_validation(): void
    {
        $this->getJson('/api/lowongans')->assertUnauthorized();

        Sanctum::actingAs($this->admin);

        $this->getJson('/api/resources')
            ->assertOk()
            ->assertJsonPath('resources.lowongans.readonly', false);

        // Validation 422
        $this->postJson('/api/lowongans', [
            'tipe' => 'invalid_type',
        ])->assertStatus(422);

        // Create
        $createRes = $this->postJson('/api/lowongans', [
            'judul' => 'Staff Quality Control',
            'departemen_id' => $this->departemen->id,
            'posisi_id' => $this->posisi->id,
            'tipe' => 'kontrak',
            'kuota' => 3,
            'status' => 'open',
            'tanggal_buka' => '2026-12-01',
            'tanggal_tutup' => '2026-12-31',
        ])->assertCreated()
            ->assertJsonPath('data.slug', 'staff-quality-control')
            ->assertJsonPath('data.departemen.nama', 'Produksi')
            ->assertJsonPath('data.posisi.nama', 'Operator Produksi');

        $id = $createRes->json('data.id');

        // Show
        $this->getJson("/api/lowongans/{$id}")
            ->assertOk()
            ->assertJsonPath('data.judul', 'Staff Quality Control')
            ->assertJsonPath('data.departemen.id', $this->departemen->id);

        // Filter & search
        $this->getJson("/api/lowongans?status=open&tipe=kontrak&departemen_id={$this->departemen->id}&search=Quality&all=1")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $id);

        // Update
        $this->patchJson("/api/lowongans/{$id}", [
            'status' => 'closed',
        ])->assertOk()
            ->assertJsonPath('data.status', 'closed');

        // Delete
        $this->deleteJson("/api/lowongans/{$id}")
            ->assertOk();

        $this->assertSoftDeleted('lowongans', ['id' => $id]);
    }
}
