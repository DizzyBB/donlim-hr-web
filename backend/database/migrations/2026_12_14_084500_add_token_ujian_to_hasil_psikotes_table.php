<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('hasil_psikotes', 'token_ujian')) {
            Schema::table('hasil_psikotes', function (Blueprint $table): void {
                $table->string('token_ujian', 100)->nullable()->after('psikotes_id')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('hasil_psikotes', 'token_ujian')) {
            Schema::table('hasil_psikotes', function (Blueprint $table): void {
                $table->dropColumn('token_ujian');
            });
        }
    }
};
