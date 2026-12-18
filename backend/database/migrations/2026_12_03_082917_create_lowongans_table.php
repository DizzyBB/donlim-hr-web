<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lowongans', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('slug')->unique();
            $table->foreignId('departemen_id')->nullable()->constrained('departemens')->nullOnDelete();
            $table->foreignId('jabatan_id')->nullable()->constrained('jabatans')->nullOnDelete();
            $table->string('tipe', 30)->default('full_time'); // full_time, magang, kontrak
            $table->string('lokasi')->default('JIPS Demak, Jawa Tengah');
            $table->unsignedInteger('kuota')->default(1);
            $table->text('deskripsi')->nullable();
            $table->text('kualifikasi')->nullable();
            $table->string('status', 30)->default('draft'); // draft, open, closed
            $table->date('tanggal_buka')->nullable();
            $table->date('tanggal_tutup')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lowongans');
    }
};
