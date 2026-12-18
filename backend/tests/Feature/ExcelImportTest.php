<?php

namespace Tests\Feature;

use App\Models\Departemen;
use App\Models\Karyawan;
use App\Models\User;
use App\Services\KaryawanImportService;
use App\Services\UserImportService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ExcelImportTest extends TestCase
{
    use DatabaseTransactions;

    protected function createTempExcel(array $rows): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($rows);

        $path = tempnam(sys_get_temp_dir(), 'test_import_') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($path);

        return $path;
    }

    public function test_user_template_download_endpoint_works(): void
    {
        $admin = User::factory()->create();

        $response = $this->actingAs($admin)->get(route('admin.users.template'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_karyawan_template_download_endpoint_works(): void
    {
        $admin = User::factory()->create();

        $response = $this->actingAs($admin)->get(route('admin.karyawans.template'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_user_import_creates_users_and_skips_duplicates(): void
    {
        // Pre-existing user
        User::create([
            'name' => 'Existing User',
            'email' => 'existing@donlim.com',
            'password' => Hash::make('password'),
        ]);

        $filePath = $this->createTempExcel([
            ['No', 'Nama Lengkap', 'Email', 'Kata Sandi'],
            [1, 'User Baru Satu', 'baru1@donlim.com', 'customPass123'],
            [2, 'User Baru Dua', 'baru2@donlim.com', ''], // Empty password -> default
            [3, 'Duplikat User', 'existing@donlim.com', 'secret'], // Should skip
            [4, 'Invalid Email User', 'not-an-email', 'secret'], // Should skip
        ]);

        $result = UserImportService::import($filePath, 'default123');

        $this->assertEquals(2, $result['imported']);
        $this->assertEquals(2, $result['skipped']);

        $user1 = User::where('email', 'baru1@donlim.com')->first();
        $this->assertNotNull($user1);
        $this->assertEquals('User Baru Satu', $user1->name);
        $this->assertTrue(Hash::check('customPass123', $user1->password));

        $user2 = User::where('email', 'baru2@donlim.com')->first();
        $this->assertNotNull($user2);
        $this->assertEquals('User Baru Dua', $user2->name);
        $this->assertTrue(Hash::check('default123', $user2->password));

        @unlink($filePath);
    }

    public function test_karyawan_import_creates_karyawan_and_matches_departemen(): void
    {
        $dept = Departemen::create([
            'nama' => 'Human Resources Department',
        ]);

        // Pre-existing karyawan with NIK KRY999
        $existingUser = User::factory()->create(['email' => 'karyawan.lama@donlim.com']);
        Karyawan::create([
            'user_id' => $existingUser->id,
            'nik' => 'KRY999',
            'posisi' => 'Senior Staff',
            'departemen_id' => $dept->id,
            'role' => 'karyawan',
        ]);

        $filePath = $this->createTempExcel([
            ['No', 'NIK', 'Nama Lengkap', 'Email', 'Departemen', 'Posisi', 'Hak Akses', 'Kata Sandi'],
            [1, 'KRY101', 'Karyawan Baru Satu', 'karyawan1@donlim.com', 'Human Resources Department', 'Staff HR', 'karyawan', 'secret123'],
            [2, 'KRY102', 'Karyawan Baru Dua', 'karyawan2@donlim.com', 'Human Resources Department', 'Supervisor HR', 'administrator', ''],
            [3, 'KRY999', 'Karyawan Duplikat NIK', 'karyawan3@donlim.com', 'HRD', 'Staff', 'karyawan', 'secret'], // Should skip duplicate NIK
        ]);

        $result = KaryawanImportService::import($filePath, 'defaultKaryawanPass');

        $this->assertEquals(2, $result['imported']);
        $this->assertEquals(1, $result['skipped']);

        $k1 = Karyawan::with('user', 'departemen')->where('nik', 'KRY101')->first();
        $this->assertNotNull($k1);
        $this->assertEquals('Karyawan Baru Satu', $k1->user->name);
        $this->assertEquals('karyawan1@donlim.com', $k1->user->email);
        $this->assertEquals($dept->id, $k1->departemen_id);
        $this->assertEquals('karyawan', $k1->role);
        $this->assertTrue(Hash::check('secret123', $k1->user->password));

        $k2 = Karyawan::with('user', 'departemen')->where('nik', 'KRY102')->first();
        $this->assertNotNull($k2);
        $this->assertEquals('Karyawan Baru Dua', $k2->user->name);
        $this->assertEquals('karyawan2@donlim.com', $k2->user->email);
        $this->assertEquals($dept->id, $k2->departemen_id);
        $this->assertEquals('administrator', $k2->role);
        $this->assertTrue(Hash::check('defaultKaryawanPass', $k2->user->password));

        @unlink($filePath);
    }

    public function test_filament_list_users_page_renders_with_import_action(): void
    {
        \App\Models\Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Resources\Users\Pages\ListUsers::class)
            ->assertSuccessful()
            ->assertActionExists('import');
    }

    public function test_filament_list_karyawans_page_renders_with_import_action(): void
    {
        \App\Models\Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Resources\Karyawans\Pages\ListKaryawans::class)
            ->assertSuccessful()
            ->assertActionExists('import');
    }
}

