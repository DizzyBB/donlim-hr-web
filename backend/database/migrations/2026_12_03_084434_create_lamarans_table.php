<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lamarans', function (Blueprint $table) {
            $table->id();
            $table->string('kode_registrasi')->unique();
            $table->foreignId('lowongan_id')->nullable()->constrained('lowongans')->nullOnDelete();
            $table->string('posisi');
            $table->string('nama_lengkap');
            $table->string('nik', 16)->index();
            $table->string('no_hp');
            $table->string('email');
            $table->string('domisili');
            $table->string('pendidikan');
            $table->text('pengalaman')->nullable();
            $table->string('cv_path')->nullable();
            $table->string('status', 30)->default('submitted'); // submitted, screening, psikotes, interview, mcu, accepted, rejected
            $table->text('catatan_hr')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lamarans');
    }
};
