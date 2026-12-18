<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ujians', function (Blueprint $table) {
            $table->string('tipe_ujian', 30)->default('standar')->after('nama_ujian');
            $table->json('kraepelin_config')->nullable()->after('durasi_menit');
        });
    }

    public function down(): void
    {
        Schema::table('ujians', function (Blueprint $table) {
            $table->dropColumn(['tipe_ujian', 'kraepelin_config']);
        });
    }
};
