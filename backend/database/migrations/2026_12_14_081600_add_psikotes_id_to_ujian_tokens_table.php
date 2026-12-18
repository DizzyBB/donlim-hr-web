<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ujian_tokens', function (Blueprint $table): void {
            $table->foreignId('ujian_id')->nullable()->change();

            if (! Schema::hasColumn('ujian_tokens', 'psikotes_id')) {
                $table->foreignId('psikotes_id')
                    ->nullable()
                    ->after('ujian_id')
                    ->constrained('psikotes')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('ujian_tokens', function (Blueprint $table): void {
            if (Schema::hasColumn('ujian_tokens', 'psikotes_id')) {
                $table->dropConstrainedForeignId('psikotes_id');
            }
        });
    }
};
