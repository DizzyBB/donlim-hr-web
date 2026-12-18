<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('soals', function (Blueprint $table): void {
            if (! Schema::hasColumn('soals', 'departemen_id')) {
                $table->foreignId('departemen_id')
                    ->nullable()
                    ->after('kategori')
                    ->constrained('departemens')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('soals', 'jabatan')) {
                $table->string('jabatan')->nullable()->after('departemen_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('soals', function (Blueprint $table): void {
            if (Schema::hasColumn('soals', 'departemen_id')) {
                $table->dropConstrainedForeignId('departemen_id');
            }
            if (Schema::hasColumn('soals', 'jabatan')) {
                $table->dropColumn('jabatan');
            }
        });
    }
};
