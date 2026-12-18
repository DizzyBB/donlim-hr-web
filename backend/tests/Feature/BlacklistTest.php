<?php

namespace Tests\Feature;

use App\Models\Blacklist;
use App\Models\User;
use App\Support\PermissionDefinition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BlacklistTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsApiAdmin(): User
    {
        $user = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

        foreach (PermissionDefinition::allPermissionNames() as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }
        $role->syncPermissions(PermissionDefinition::allPermissionNames());
        $user->assignRole($role);

        Sanctum::actingAs($user);

        return $user;
    }

    public function test_blacklisted_candidate_can_apply_but_is_automatically_rejected(): void
    {
        $this->actingAsApiAdmin();

        Blacklist::create([
            'nik' => '3321012345678901',
            'nama' => 'Budi Santoso',
            'email' => 'budi.blocked@example.com',
            'no_hp' => '081234567890',
            'sumber' => Blacklist::SUMBER_KARYAWAN,
            'kategori' => 'pelanggaran_disiplin',
            'tipe' => Blacklist::TIPE_PERMANEN,
            'alasan' => 'Pelanggaran disiplin berat.',
            'status' => Blacklist::STATUS_AKTIF,
        ]);

        // 1. Kandidat blacklist masih bisa mendaftar akun
        $regRes = $this->postJson('/api/v1/recruitment/kandidat/register', [
            'name' => 'Budi Baru',
            'nik' => '3321012345678901',
            'email' => 'budi.baru@example.com',
            'no_hp' => '089999999999',
            'password' => 'password123',
        ]);
        $regRes->assertStatus(201);

        // 2. Kandidat blacklist masih bisa melamar (201), namun status otomatis rejected
        $applyRes = $this->postJson('/api/v1/lamarans', [
            'nama_lengkap' => 'Budi Baru',
            'nik' => '3321099999999999',
            'email' => 'lain@example.com',
            'no_hp' => '0812-3456-7890',
            'posisi' => 'Operator Produksi',
            'domisili' => 'Demak',
            'pendidikan' => 'SMA/SMK',
        ]);

        $applyRes->assertStatus(201)
            ->assertJsonPath('data.status', 'rejected');

        $catatan = (string) $applyRes->json('data.catatan_hr');
        $this->assertNotEmpty($catatan);
        $this->assertStringNotContainsStringIgnoringCase('blacklist', $catatan);
    }

    public function test_revoked_and_expired_blacklist_stay_submitted(): void
    {
        $this->actingAsApiAdmin();

        // Kedaluwarsa kemarin
        Blacklist::create([
            'nik' => '3321011111111111',
            'nama' => 'Siti Expired',
            'email' => 'expired@example.com',
            'sumber' => Blacklist::SUMBER_KANDIDAT,
            'kategori' => 'mangkir',
            'tipe' => Blacklist::TIPE_SEMENTARA,
            'berlaku_sampai' => now()->subDay()->toDateString(),
            'alasan' => 'Tidak hadir wawancara.',
            'status' => Blacklist::STATUS_AKTIF,
        ]);

        // Dicabut
        Blacklist::create([
            'nik' => '3321022222222222',
            'nama' => 'Andi Dicabut',
            'email' => 'dicabut@example.com',
            'sumber' => Blacklist::SUMBER_KANDIDAT,
            'kategori' => 'lainnya',
            'tipe' => Blacklist::TIPE_PERMANEN,
            'alasan' => 'Salah input.',
            'status' => Blacklist::STATUS_DICABUT,
        ]);

        $res = $this->postJson('/api/v1/lamarans', [
            'nama_lengkap' => 'Andi Dicabut',
            'nik' => '3321022222222222',
            'email' => 'dicabut@example.com',
            'no_hp' => '081300001111',
            'posisi' => 'Operator Produksi',
            'domisili' => 'Demak',
            'pendidikan' => 'SMA/SMK',
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('data.status', 'submitted');

        $this->assertNull(Blacklist::findActiveMatch('3321011111111111', 'expired@example.com'));
        $this->assertNull(Blacklist::findActiveMatch('3321022222222222', 'dicabut@example.com'));
    }
}
