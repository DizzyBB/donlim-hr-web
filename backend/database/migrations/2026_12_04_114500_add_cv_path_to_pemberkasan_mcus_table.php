<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pemberkasan_mcus', function (Blueprint $table): void {
            if (! Schema::hasColumn('pemberkasan_mcus', 'cv_path')) {
                $table->string('cv_path')->nullable()->after('no_hp');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pemberkasan_mcus', function (Blueprint $table): void {
            if (Schema::hasColumn('pemberkasan_mcus', 'cv_path')) {
                $table->dropColumn('cv_path');
            }
        });
    }
};
