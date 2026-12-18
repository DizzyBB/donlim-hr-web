<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('psikotes', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_ujian');
            $table->string('tipe_ujian')->default('standar');
            $table->unsignedInteger('durasi_menit')->default(60);
            $table->string('jenis')->default('karyawan_baru');
            $table->foreignId('departemen_id')->nullable()->constrained('departemens')->nullOnDelete();
            $table->foreignId('karyawan_id')->nullable()->constrained('karyawans')->nullOnDelete();
            $table->json('kraepelin_config')->nullable();
            $table->json('butir_soal')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('psikotes');
    }
};
