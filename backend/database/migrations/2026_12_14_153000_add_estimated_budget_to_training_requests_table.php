<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('training_requests', 'estimated_budget')) {
            Schema::table('training_requests', function (Blueprint $table): void {
                $table->decimal('estimated_budget', 15, 2)->nullable()->after('type');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('training_requests', 'estimated_budget')) {
            Schema::table('training_requests', function (Blueprint $table): void {
                $table->dropColumn('estimated_budget');
            });
        }
    }
};
