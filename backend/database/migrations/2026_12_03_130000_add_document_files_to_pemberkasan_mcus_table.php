<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pemberkasan_mcus', function (Blueprint $table) {
            $table->string('ktp_path', 500)->nullable()->after('no_hp');
            $table->string('kk_path', 500)->nullable()->after('ktp_path');
            $table->string('ijazah_path', 500)->nullable()->after('kk_path');
            $table->string('pas_foto_path', 500)->nullable()->after('ijazah_path');
            $table->string('skck_path', 500)->nullable()->after('pas_foto_path');
            $table->string('npwp_bpjs_path', 500)->nullable()->after('skck_path');
            $table->string('mcu_file_path', 500)->nullable()->after('npwp_bpjs_path');
        });
    }

    public function down(): void
    {
        Schema::table('pemberkasan_mcus', function (Blueprint $table) {
            $table->dropColumn([
                'ktp_path',
                'kk_path',
                'ijazah_path',
                'pas_foto_path',
                'skck_path',
                'npwp_bpjs_path',
                'mcu_file_path',
            ]);
        });
    }
};
