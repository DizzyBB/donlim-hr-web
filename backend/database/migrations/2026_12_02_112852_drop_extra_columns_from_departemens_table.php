<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('departemens', function (Blueprint $table) {
            if (Schema::hasColumn('departemens', 'kode')) {
                $table->dropUnique(['kode']);
                $table->dropColumn('kode');
            }
            if (Schema::hasColumn('departemens', 'deskripsi')) {
                $table->dropColumn('deskripsi');
            }
            if (Schema::hasColumn('departemens', 'is_active')) {
                $table->dropColumn('is_active');
            }
        });
    }

    public function down(): void
    {
        Schema::table('departemens', function (Blueprint $table) {
            $table->string('kode', 50)->nullable()->unique()->after('id');
            $table->text('deskripsi')->nullable()->after('nama');
            $table->boolean('is_active')->default(true)->after('deskripsi');
        });
    }
};
