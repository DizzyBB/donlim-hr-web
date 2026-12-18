<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemberkasan_mcus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lamaran_id')->nullable()->constrained('lamarans')->nullOnDelete();
            $table->string('nik', 16)->index();
            $table->string('nama_lengkap');
            $table->string('no_hp', 50);
            $table->string('jenis_kegiatan', 30)->default('PEMBERKASAN_MCU')->index();
            $table->date('tanggal_pemberkasan')->nullable();
            $table->string('waktu_pemberkasan', 10)->nullable();
            $table->string('status_berkas', 30)->default('BELUM_DIPERIKSA')->index();
            $table->text('keterangan_pemberkasan')->nullable();
            $table->date('tanggal_mcu')->nullable();
            $table->string('waktu_mcu', 10)->nullable();
            $table->text('keterangan_mcu')->nullable();
            $table->string('status_verifikasi_hr', 30)->default('pending')->index();
            $table->text('catatan_hr')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemberkasan_mcus');
    }
};
