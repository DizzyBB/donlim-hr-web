<?php

namespace Tests\Feature;

use App\Filament\Resources\UjianTokens\Pages\ListUjianTokens;
use App\Filament\Resources\UjianTokens\UjianTokenResource;
use App\Models\Psikotes;
use App\Models\Ujian;
use App\Models\UjianToken;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TokenSeparationByRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_role_with_only_psikotes_token_permission_only_sees_psikotes_tokens(): void
    {
        $ujian = Ujian::create([
            'nama_ujian' => 'Ujian K3 Training',
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 30,
        ]);
        $psikotes = Psikotes::create([
            'nama_ujian' => 'Psikotes Kraepelin Batch 1',
            'tipe_ujian' => 'kraepelin',
            'durasi_menit' => 15,
        ]);

        $tokenUjian = UjianToken::create([
            'ujian_id' => $ujian->id,
            'token' => 'UJN-TEST01',
            'is_active' => true,
        ]);
        $tokenPsikotes = UjianToken::create([
            'psikotes_id' => $psikotes->id,
            'token' => 'PSI-TEST01',
            'is_active' => true,
        ]);

        $recruiter = User::factory()->create();
        $recruiter->givePermissionTo(['view_psikotes_tokens', 'create_psikotes_tokens', 'edit_psikotes_tokens']);

        $this->actingAs($recruiter);

        $this->assertSame('Token Psikotes', UjianTokenResource::getNavigationLabel());
        $this->assertTrue($recruiter->can('view', $tokenPsikotes));
        $this->assertFalse($recruiter->can('view', $tokenUjian));
        $this->assertTrue($recruiter->can('update', $tokenPsikotes));
        $this->assertFalse($recruiter->can('update', $tokenUjian));

        Livewire::test(ListUjianTokens::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$tokenPsikotes])
            ->assertCanNotSeeTableRecords([$tokenUjian]);
    }

    public function test_role_with_only_ujian_token_permission_only_sees_ujian_tokens(): void
    {
        $ujian = Ujian::create([
            'nama_ujian' => 'Ujian K3 Training',
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 30,
        ]);
        $psikotes = Psikotes::create([
            'nama_ujian' => 'Psikotes Kraepelin Batch 1',
            'tipe_ujian' => 'kraepelin',
            'durasi_menit' => 15,
        ]);

        $tokenUjian = UjianToken::create([
            'ujian_id' => $ujian->id,
            'token' => 'UJN-TEST02',
            'is_active' => true,
        ]);
        $tokenPsikotes = UjianToken::create([
            'psikotes_id' => $psikotes->id,
            'token' => 'PSI-TEST02',
            'is_active' => true,
        ]);

        $trainer = User::factory()->create();
        $trainer->givePermissionTo(['view_ujian_tokens', 'create_ujian_tokens', 'edit_ujian_tokens']);

        $this->actingAs($trainer);

        $this->assertSame('Token Daftar Ujian', UjianTokenResource::getNavigationLabel());
        $this->assertTrue($trainer->can('view', $tokenUjian));
        $this->assertFalse($trainer->can('view', $tokenPsikotes));

        Livewire::test(ListUjianTokens::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$tokenUjian])
            ->assertCanNotSeeTableRecords([$tokenPsikotes]);
    }

    public function test_super_admin_sees_separated_tabs_and_generate_code_uses_distinct_prefixes(): void
    {
        $this->assertStringStartsWith('PSI-', UjianToken::generateCode('psikotes'));
        $this->assertStringStartsWith('UJN-', UjianToken::generateCode('ujian'));

        $ujian = Ujian::create([
            'nama_ujian' => 'Ujian SOP Produksi',
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 30,
        ]);
        $psikotes = Psikotes::create([
            'nama_ujian' => 'Psikotes Logika',
            'tipe_ujian' => 'standar',
            'durasi_menit' => 30,
        ]);

        $tokenUjian = UjianToken::create([
            'ujian_id' => $ujian->id,
            'token' => 'UJN-ADM001',
            'is_active' => true,
        ]);
        $tokenPsikotes = UjianToken::create([
            'psikotes_id' => $psikotes->id,
            'token' => 'PSI-ADM001',
            'is_active' => true,
        ]);

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('Super Admin');

        $this->actingAs($superAdmin);

        $this->assertSame('Manajemen Token', UjianTokenResource::getNavigationLabel());

        // Default tab 'psikotes' hanya menampilkan token Psikotes
        Livewire::test(ListUjianTokens::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$tokenPsikotes])
            ->assertCanNotSeeTableRecords([$tokenUjian])
            ->set('activeTab', 'ujian')
            ->assertCanSeeTableRecords([$tokenUjian])
            ->assertCanNotSeeTableRecords([$tokenPsikotes]);
    }
}
