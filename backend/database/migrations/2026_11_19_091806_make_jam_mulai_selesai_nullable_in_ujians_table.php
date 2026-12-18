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
            $table->time('jam_mulai')->default('00:00:00')->nullable()->change();
            $table->time('jam_selesai')->default('23:59:59')->nullable()->change();
            $table->boolean('acak_soal')->default(false)->change();
            $table->boolean('acak_jawaban')->default(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ujians', function (Blueprint $table) {
            $table->time('jam_mulai')->default(null)->nullable(false)->change();
            $table->time('jam_selesai')->default(null)->nullable(false)->change();
        });
    }
};
