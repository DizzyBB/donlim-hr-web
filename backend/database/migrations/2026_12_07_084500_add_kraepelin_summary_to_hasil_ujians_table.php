<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hasil_ujians', function (Blueprint $table): void {
            if (! Schema::hasColumn('hasil_ujians', 'kraepelin_summary')) {
                $table->json('kraepelin_summary')->nullable()->after('nilai_total');
            }
        });
    }

    public function down(): void
    {
        Schema::table('hasil_ujians', function (Blueprint $table): void {
            if (Schema::hasColumn('hasil_ujians', 'kraepelin_summary')) {
                $table->dropColumn('kraepelin_summary');
            }
        });
    }
};
