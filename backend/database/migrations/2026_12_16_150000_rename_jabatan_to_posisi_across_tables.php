<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('jabatans') && ! Schema::hasTable('posisis')) {
            Schema::rename('jabatans', 'posisis');
        }

        if (Schema::hasTable('karyawans') && Schema::hasColumn('karyawans', 'jabatan') && ! Schema::hasColumn('karyawans', 'posisi')) {
            Schema::table('karyawans', function (Blueprint $table): void {
                $table->renameColumn('jabatan', 'posisi');
            });
        }

        if (Schema::hasTable('soals') && Schema::hasColumn('soals', 'jabatan') && ! Schema::hasColumn('soals', 'posisi')) {
            Schema::table('soals', function (Blueprint $table): void {
                $table->renameColumn('jabatan', 'posisi');
            });
        }

        if (Schema::hasTable('lowongans') && Schema::hasColumn('lowongans', 'jabatan_id') && ! Schema::hasColumn('lowongans', 'posisi_id')) {
            Schema::table('lowongans', function (Blueprint $table): void {
                try {
                    $table->dropForeign(['jabatan_id']);
                } catch (\Throwable) {
                }
            });
            Schema::table('lowongans', function (Blueprint $table): void {
                $table->renameColumn('jabatan_id', 'posisi_id');
            });
            Schema::table('lowongans', function (Blueprint $table): void {
                $table->foreign('posisi_id')->references('id')->on('posisis')->nullOnDelete();
            });
        }

        if (Schema::hasTable('recruitment_needs') && Schema::hasColumn('recruitment_needs', 'jabatan_id') && ! Schema::hasColumn('recruitment_needs', 'posisi_id')) {
            Schema::table('recruitment_needs', function (Blueprint $table): void {
                try {
                    $table->dropForeign(['jabatan_id']);
                } catch (\Throwable) {
                }
            });
            Schema::table('recruitment_needs', function (Blueprint $table): void {
                $table->renameColumn('jabatan_id', 'posisi_id');
            });
            Schema::table('recruitment_needs', function (Blueprint $table): void {
                $table->foreign('posisi_id')->references('id')->on('posisis')->nullOnDelete();
            });
        }

        if (Schema::hasTable('certificates') && Schema::hasColumn('certificates', 'employee_jabatan') && ! Schema::hasColumn('certificates', 'employee_posisi')) {
            Schema::table('certificates', function (Blueprint $table): void {
                $table->renameColumn('employee_jabatan', 'employee_posisi');
            });
        }

        if (Schema::hasTable('training_agreements') && Schema::hasColumn('training_agreements', 'jabatan') && ! Schema::hasColumn('training_agreements', 'posisi')) {
            Schema::table('training_agreements', function (Blueprint $table): void {
                $table->renameColumn('jabatan', 'posisi');
            });
        }

        if (Schema::hasTable('blacklists') && Schema::hasColumn('blacklists', 'jabatan_terakhir') && ! Schema::hasColumn('blacklists', 'posisi_terakhir')) {
            Schema::table('blacklists', function (Blueprint $table): void {
                $table->renameColumn('jabatan_terakhir', 'posisi_terakhir');
            });
        }

        if (Schema::hasTable('proposal_kemitraans') && Schema::hasColumn('proposal_kemitraans', 'jabatan_pic') && ! Schema::hasColumn('proposal_kemitraans', 'posisi_pic')) {
            Schema::table('proposal_kemitraans', function (Blueprint $table): void {
                $table->renameColumn('jabatan_pic', 'posisi_pic');
            });
        }

        if (Schema::hasTable('permissions')) {
            foreach (['view', 'create', 'edit', 'delete'] as $action) {
                $old = "{$action}_jabatans";
                $new = "{$action}_posisis";
                if (DB::table('permissions')->where('name', $old)->exists() && ! DB::table('permissions')->where('name', $new)->exists()) {
                    DB::table('permissions')->where('name', $old)->update(['name' => $new]);
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('permissions')) {
            foreach (['view', 'create', 'edit', 'delete'] as $action) {
                $old = "{$action}_jabatans";
                $new = "{$action}_posisis";
                if (DB::table('permissions')->where('name', $new)->exists() && ! DB::table('permissions')->where('name', $old)->exists()) {
                    DB::table('permissions')->where('name', $new)->update(['name' => $old]);
                }
            }
        }

        if (Schema::hasTable('proposal_kemitraans') && Schema::hasColumn('proposal_kemitraans', 'posisi_pic')) {
            Schema::table('proposal_kemitraans', fn (Blueprint $t) => $t->renameColumn('posisi_pic', 'jabatan_pic'));
        }
        if (Schema::hasTable('blacklists') && Schema::hasColumn('blacklists', 'posisi_terakhir')) {
            Schema::table('blacklists', fn (Blueprint $t) => $t->renameColumn('posisi_terakhir', 'jabatan_terakhir'));
        }
        if (Schema::hasTable('training_agreements') && Schema::hasColumn('training_agreements', 'posisi')) {
            Schema::table('training_agreements', fn (Blueprint $t) => $t->renameColumn('posisi', 'jabatan'));
        }
        if (Schema::hasTable('certificates') && Schema::hasColumn('certificates', 'employee_posisi')) {
            Schema::table('certificates', fn (Blueprint $t) => $t->renameColumn('employee_posisi', 'employee_jabatan'));
        }

        if (Schema::hasTable('recruitment_needs') && Schema::hasColumn('recruitment_needs', 'posisi_id')) {
            Schema::table('recruitment_needs', function (Blueprint $t): void {
                try {
                    $t->dropForeign(['posisi_id']);
                } catch (\Throwable) {
                }
            });
            Schema::table('recruitment_needs', fn (Blueprint $t) => $t->renameColumn('posisi_id', 'jabatan_id'));
        }

        if (Schema::hasTable('lowongans') && Schema::hasColumn('lowongans', 'posisi_id')) {
            Schema::table('lowongans', function (Blueprint $t): void {
                try {
                    $t->dropForeign(['posisi_id']);
                } catch (\Throwable) {
                }
            });
            Schema::table('lowongans', fn (Blueprint $t) => $t->renameColumn('posisi_id', 'jabatan_id'));
        }

        if (Schema::hasTable('soals') && Schema::hasColumn('soals', 'posisi')) {
            Schema::table('soals', fn (Blueprint $t) => $t->renameColumn('posisi', 'jabatan'));
        }
        if (Schema::hasTable('karyawans') && Schema::hasColumn('karyawans', 'posisi')) {
            Schema::table('karyawans', fn (Blueprint $t) => $t->renameColumn('posisi', 'jabatan'));
        }
        if (Schema::hasTable('posisis') && ! Schema::hasTable('jabatans')) {
            Schema::rename('posisis', 'jabatans');
        }
    }
};
