<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hasil_ujians', function (Blueprint $table) {
            $table->unsignedBigInteger('karyawan_id')->nullable()->change();
            $table->foreignId('lamaran_id')->nullable()->after('karyawan_id')->constrained('lamarans')->nullOnDelete();
            $table->string('nama_peserta')->nullable()->after('lamaran_id');
            $table->string('token_ujian', 100)->nullable()->after('nama_peserta');
        });
    }

    public function down(): void
    {
        Schema::table('hasil_ujians', function (Blueprint $table) {
            $table->dropForeign(['lamaran_id']);
            $table->dropColumn(['lamaran_id', 'nama_peserta', 'token_ujian']);
        });
    }
};
