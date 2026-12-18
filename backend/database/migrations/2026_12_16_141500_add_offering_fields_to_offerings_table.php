<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offerings', function (Blueprint $table): void {
            $table->date('tanggal_offering')->nullable()->after('lamaran_id');
            $table->decimal('tunjangan_kinerja', 15, 2)->default(0)->after('tunjangan');
            $table->string('komponen_lain', 255)->nullable()->after('tunjangan_kinerja');
            $table->text('tanggapan_kandidat')->nullable()->after('komponen_lain');
        });
    }

    public function down(): void
    {
        Schema::table('offerings', function (Blueprint $table): void {
            $table->dropColumn(['tanggal_offering', 'tunjangan_kinerja', 'komponen_lain', 'tanggapan_kandidat']);
        });
    }
};
