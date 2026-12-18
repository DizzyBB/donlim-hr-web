<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE ujians MODIFY COLUMN jenis VARCHAR(50) NOT NULL DEFAULT 'karyawan_baru'");
        }

        Schema::table('ujians', function (Blueprint $table) {
            $table->foreignId('departemen_id')->nullable()->after('karyawan_id')->constrained('departemens')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ujians', function (Blueprint $table) {
            $table->dropForeign(['departemen_id']);
            $table->dropColumn('departemen_id');
        });
    }
};
