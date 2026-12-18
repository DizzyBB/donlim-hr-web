<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hasil_psikotes', function (Blueprint $table): void {
            if (! Schema::hasColumn('hasil_psikotes', 'nilai_otomatis')) {
                $table->decimal('nilai_otomatis', 6, 2)->nullable()->after('posisi');
            }
            if (! Schema::hasColumn('hasil_psikotes', 'nilai_manual')) {
                $table->decimal('nilai_manual', 6, 2)->nullable()->after('nilai_otomatis');
            }
            if (! Schema::hasColumn('hasil_psikotes', 'kraepelin_summary')) {
                $table->json('kraepelin_summary')->nullable()->after('catatan_hr');
            }
            if (! Schema::hasColumn('hasil_psikotes', 'detail_jawaban')) {
                $table->json('detail_jawaban')->nullable()->after('kraepelin_summary');
            }
        });
    }

    public function down(): void
    {
        Schema::table('hasil_psikotes', function (Blueprint $table): void {
            $columns = array_filter([
                Schema::hasColumn('hasil_psikotes', 'nilai_otomatis') ? 'nilai_otomatis' : null,
                Schema::hasColumn('hasil_psikotes', 'nilai_manual') ? 'nilai_manual' : null,
                Schema::hasColumn('hasil_psikotes', 'kraepelin_summary') ? 'kraepelin_summary' : null,
                Schema::hasColumn('hasil_psikotes', 'detail_jawaban') ? 'detail_jawaban' : null,
            ]);

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
