<?php

namespace Tests\Feature;

use App\Models\Kandidat;
use App\Models\Lamaran;
use App\Models\PemberkasanMcu;
use App\Models\User;
use App\Support\PermissionDefinition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProfileDocumentSyncTest extends TestCase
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

    public function test_profile_documents_stay_in_kandidats_until_lamaran_enters_mcu_stage(): void
    {
        Storage::fake('public');
        $this->actingAsApiAdmin();

        $candidateUser = User::factory()->create([
            'name' => 'Siti Aminah',
            'email' => 'siti@example.com',
        ]);
        $kandidat = Kandidat::create([
            'user_id' => $candidateUser->id,
            'nik' => '3321012345678999',
            'no_hp' => '081234567899',
        ]);

        // 1. Kandidat mengunggah dokumen di halaman Profil (belum ada lamaran MCU)
        $res = $this->post("/api/v1/recruitment/kandidat/{$candidateUser->id}", [
            'name' => 'Siti Aminah',
            'nik' => '3321012345678999',
            'no_hp' => '081234567899',
            'domisili' => 'Demak',
            'pendidikan' => 'S1',
            'cv' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
            'surat_lamaran' => UploadedFile::fake()->create('lamaran.pdf', 100, 'application/pdf'),
            'ktp' => UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf'),
            'kk' => UploadedFile::fake()->create('kk.pdf', 100, 'application/pdf'),
            'ijazah' => UploadedFile::fake()->create('ijazah.pdf', 100, 'application/pdf'),
            'pas_foto' => UploadedFile::fake()->image('foto.jpg'),
            'skck' => UploadedFile::fake()->create('skck.pdf', 100, 'application/pdf'),
        ]);

        $res->assertOk();

        // Tersimpan di tabel kandidats
        $kandidat->refresh();
        $this->assertSame(7, $kandidat->uploadedDocumentsCount());

        // Tabel pemberkasan_mcus TETAP KOSONG (0 baris)!
        $this->assertSame(0, PemberkasanMcu::count());

        // 2. Kandidat melamar (status masih submitted) → pemberkasan_mcus tetap kosong
        $lamaran = Lamaran::create([
            'posisi' => 'Admin HR',
            'nama_lengkap' => 'Siti Aminah',
            'nik' => '3321012345678999',
            'no_hp' => '081234567899',
            'email' => 'siti@example.com',
            'domisili' => 'Demak',
            'pendidikan' => 'S1',
            'status' => 'submitted',
        ]);
        $this->assertSame(0, PemberkasanMcu::count());

        // 3. HR memindahkan status lamaran ke tahap 'mcu' → otomatis sinkron ke pemberkasan_mcus!
        $lamaran->update(['status' => 'mcu']);

        $this->assertSame(1, PemberkasanMcu::count());
        $pemberkasan = PemberkasanMcu::first();
        $this->assertNotNull($pemberkasan);
        $this->assertSame($lamaran->id, $pemberkasan->lamaran_id);
        $this->assertSame($kandidat->cv_path, $pemberkasan->cv_path);
        $this->assertSame($kandidat->skck_path, $pemberkasan->skck_path);
    }
}
