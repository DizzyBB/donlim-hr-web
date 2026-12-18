<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pemberkasan_mcus', function (Blueprint $table) {
            $table->dropColumn('status_berkas');
        });
    }

    public function down(): void
    {
        Schema::table('pemberkasan_mcus', function (Blueprint $table) {
            $table->string('status_berkas', 30)->default('BELUM_DIPERIKSA')->index();
        });
    }
};
