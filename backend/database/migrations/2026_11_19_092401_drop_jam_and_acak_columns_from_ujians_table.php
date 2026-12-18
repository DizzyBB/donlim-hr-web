<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('ujians', function (Blueprint $table) {
            $table->dropColumn(['jam_mulai', 'jam_selesai', 'acak_soal', 'acak_jawaban']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ujians', function (Blueprint $table) {
            $table->time('jam_mulai')->default('00:00:00')->nullable();
            $table->time('jam_selesai')->default('23:59:59')->nullable();
            $table->boolean('acak_soal')->default(false);
            $table->boolean('acak_jawaban')->default(false);
        });
    }
};
