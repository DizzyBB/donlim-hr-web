<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blacklists', function (Blueprint $table): void {
            $table->id();
            $table->string('nik', 32)->nullable()->index();
            $table->string('nama', 150);
            $table->string('email', 150)->nullable()->index();
            $table->string('no_hp', 50)->nullable()->index();
            $table->string('sumber', 30)->default('manual')->index(); // kandidat | karyawan | manual
            $table->foreignId('kandidat_id')->nullable()->constrained('kandidats')->nullOnDelete();
            $table->foreignId('karyawan_id')->nullable()->constrained('karyawans')->nullOnDelete();
            $table->string('jabatan_terakhir', 150)->nullable();
            $table->string('departemen_terakhir', 150)->nullable();
            $table->string('kategori', 50)->default('lainnya');
            $table->string('tipe', 20)->default('permanen'); // permanen | sementara
            $table->date('berlaku_sampai')->nullable();
            $table->text('alasan');
            $table->string('bukti_path')->nullable();
            $table->string('status', 20)->default('aktif')->index(); // aktif | dicabut
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('dicabut_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dicabut_pada')->nullable();
            $table->text('alasan_pencabutan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blacklists');
    }
};
