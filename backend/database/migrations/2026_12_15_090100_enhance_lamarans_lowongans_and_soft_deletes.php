<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lowongans', function (Blueprint $table): void {
            if (! Schema::hasColumn('lowongans', 'pic_user_id')) {
                $table->foreignId('pic_user_id')->nullable()->after('jabatan_id')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('lowongans', 'recruitment_need_id')) {
                $table->foreignId('recruitment_need_id')->nullable()->after('pic_user_id')->constrained('recruitment_needs')->nullOnDelete();
            }
            if (! Schema::hasColumn('lowongans', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        Schema::table('lamarans', function (Blueprint $table): void {
            if (! Schema::hasColumn('lamarans', 'recruitment_source_id')) {
                $table->foreignId('recruitment_source_id')->nullable()->after('lowongan_id')->constrained('recruitment_sources')->nullOnDelete();
            }
            if (! Schema::hasColumn('lamarans', 'sumber_rekrutmen')) {
                $table->string('sumber_rekrutmen', 100)->nullable()->after('recruitment_source_id');
            }
            if (! Schema::hasColumn('lamarans', 'pic_user_id')) {
                $table->foreignId('pic_user_id')->nullable()->after('sumber_rekrutmen')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('lamarans', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        foreach (['kandidats', 'karyawans', 'certificates', 'training_agreements', 'hasil_psikotes'] as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->softDeletes();
                });
            }
        }
    }

    public function down(): void
    {
        // Keep soft deletes and columns safe on rollback
    }
};
