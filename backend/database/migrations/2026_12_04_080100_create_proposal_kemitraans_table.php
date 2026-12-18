<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proposal_kemitraans', function (Blueprint $table) {
            $table->id();
            $table->string('kode_proposal', 40)->unique();
            $table->string('nama_kampus', 200);
            $table->string('nama_pic', 150);
            $table->string('jabatan_pic', 120)->nullable();
            $table->string('email', 150);
            $table->string('no_hp', 50);
            $table->string('jenis_program', 100)->default('magang_pkl');
            $table->text('deskripsi_program');
            $table->string('proposal_path', 255)->nullable();
            $table->string('status', 30)->default('menunggu')->index();
            $table->text('catatan_hr')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proposal_kemitraans');
    }
};
