<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hasil_psikotes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('psikotes_id')->nullable()->constrained('psikotes')->nullOnDelete();
            $table->string('nama_peserta');
            $table->string('nik')->nullable();
            $table->string('posisi')->nullable();
            $table->decimal('nilai', 6, 2)->nullable();
            $table->string('status')->default('Menunggu Penilaian');
            $table->text('catatan_hr')->nullable();
            $table->timestamp('waktu_selesai')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hasil_psikotes');
    }
};
