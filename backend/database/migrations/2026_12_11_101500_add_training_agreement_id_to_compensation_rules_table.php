<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compensation_rules', function (Blueprint $table): void {
            if (! Schema::hasColumn('compensation_rules', 'training_agreement_id')) {
                $table->foreignId('training_agreement_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('training_agreements')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('compensation_rules', function (Blueprint $table): void {
            if (Schema::hasColumn('compensation_rules', 'training_agreement_id')) {
                $table->dropConstrainedForeignId('training_agreement_id');
            }
        });
    }
};
