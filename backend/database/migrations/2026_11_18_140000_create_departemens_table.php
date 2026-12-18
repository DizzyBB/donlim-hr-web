<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('departemens', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50)->nullable()->unique();
            $table->string('nama', 150)->unique();
            $table->text('deskripsi')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Seed awal departemen dari data karyawan yang sudah ada
        $defaults = [
            ['kode' => 'FIN', 'nama' => 'Finance', 'deskripsi' => 'Departemen Keuangan & Akuntansi'],
            ['kode' => 'IT', 'nama' => 'IT', 'deskripsi' => 'Departemen Teknologi Informasi & Sistem'],
            ['kode' => 'MKT', 'nama' => 'Marketing', 'deskripsi' => 'Departemen Pemasaran & Penjualan'],
            ['kode' => 'PROD', 'nama' => 'Produksi', 'deskripsi' => 'Departemen Operasional & Produksi'],
            ['kode' => 'HR', 'nama' => 'Human Resources', 'deskripsi' => 'Departemen Sumber Daya Manusia & Personalia'],
            ['kode' => 'LOG', 'nama' => 'Logistik', 'deskripsi' => 'Departemen Pergudangan & Logistik'],
            ['kode' => 'LGL', 'nama' => 'Legal', 'deskripsi' => 'Departemen Hukum & Perizinan'],
            ['kode' => 'IND', 'nama' => 'Orientasi & Induksi', 'deskripsi' => 'Departemen Program Orientasi Karyawan Baru'],
        ];

        foreach ($defaults as $item) {
            DB::table('departemens')->insertOrIgnore([
                'kode' => $item['kode'],
                'nama' => $item['nama'],
                'deskripsi' => $item['deskripsi'],
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('departemens');
    }
};
