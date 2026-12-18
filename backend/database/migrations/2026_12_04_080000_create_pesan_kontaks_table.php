<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesan_kontaks', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('perusahaan', 150)->nullable();
            $table->string('email', 150);
            $table->string('telepon', 50)->nullable();
            $table->string('topik', 100)->default('general');
            $table->text('pesan');
            $table->string('status', 30)->default('baru')->index();
            $table->text('catatan_admin')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesan_kontaks');
    }
};
