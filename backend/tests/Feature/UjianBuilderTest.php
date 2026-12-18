<?php

namespace Tests\Feature;

use App\Models\Ujian;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UjianBuilderTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->admin = User::factory()->create([
            'email' => 'builder-admin@donlim.test',
            'password' => Hash::make('secret123'),
        ]);
        $this->admin->assignRole('Super Admin');
    }

    public function test_create_ujian_page_renders_react_builder_mount(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/ujians/create')
            ->assertOk()
            ->assertSee('ujian-builder-root')
            ->assertSee('ujian-builder-props');
    }

    public function test_builder_can_create_and_update_standar_ujian_and_query_bank_soal(): void
    {
        $res = $this->actingAs($this->admin)
            ->postJson('/admin/ujians-builder', [
                'nama_ujian' => 'Tes Logika React Builder',
                'tipe_ujian' => 'standar',
                'durasi_menit' => 45,
                'jenis' => 'karyawan_baru',
                'butir_soal' => [
                    [
                        'tipe' => 'pg',
                        'bobot' => 50,
                        'kategori' => 'Logika',
                        'pertanyaan' => '2 + 2 = ?',
                        'opsi' => ['3', '4', '5', '6'],
                        'jawaban_index' => 1,
                    ],
                    [
                        'tipe' => 'bs',
                        'bobot' => 50,
                        'kategori' => 'K3',
                        'pertanyaan' => 'Helm safety wajib dipakai di area produksi.',
                        'jawaban_singkat' => 'benar',
                    ],
                ],
            ])
            ->assertCreated()
            ->assertJsonStructure(['id', 'redirect_url', 'edit_url']);

        $ujian = Ujian::findOrFail($res->json('id'));
        $this->assertSame('standar', $ujian->tipe_ujian);
        $this->assertSame(2, $ujian->soal()->count());

        $this->actingAs($this->admin)
            ->get("/admin/ujians/{$ujian->id}/edit")
            ->assertOk()
            ->assertSee('ujian-builder-root');

        $this->actingAs($this->admin)
            ->getJson('/admin/ujians-builder/bank-soal?q=Helm')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_builder_can_create_kraepelin_ujian_with_auto_duration(): void
    {
        $res = $this->actingAs($this->admin)
            ->postJson('/admin/ujians-builder', [
                'nama_ujian' => 'Psikotes Kraepelin Operator',
                'tipe_ujian' => 'kraepelin',
                'durasi_menit' => 10,
                'jenis' => 'karyawan_baru',
                'kraepelin_config' => [
                    'jumlah_kolom' => 40,
                    'angka_per_kolom' => 25,
                    'detik_per_kolom' => 15,
                    'arah' => 'bawah_ke_atas',
                ],
            ])
            ->assertCreated();

        $ujian = Ujian::findOrFail($res->json('id'));
        $this->assertSame('kraepelin', $ujian->tipe_ujian);
        $this->assertSame(10, $ujian->durasi_menit);
        $this->assertSame(40, $ujian->kraepelin_config['jumlah_kolom']);
        $this->assertSame('bawah_ke_atas', $ujian->kraepelin_config['arah']);
    }
}
