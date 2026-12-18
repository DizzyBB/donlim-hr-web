<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pemberkasan_mcus', function (Blueprint $table) {
            $table->dropColumn([
                'tanggal_pemberkasan',
                'waktu_pemberkasan',
                'tanggal_mcu',
                'waktu_mcu',
                'keterangan_mcu',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('pemberkasan_mcus', function (Blueprint $table) {
            $table->date('tanggal_pemberkasan')->nullable();
            $table->string('waktu_pemberkasan', 10)->nullable();
            $table->date('tanggal_mcu')->nullable();
            $table->string('waktu_mcu', 10)->nullable();
            $table->text('keterangan_mcu')->nullable();
        });
    }
};
