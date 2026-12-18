<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table): void {
            $table->foreignId('karyawan_id')->nullable()->change();

            if (! Schema::hasColumn('certificates', 'employee_nik')) {
                $table->string('employee_nik')->nullable()->after('karyawan_id');
            }
            if (! Schema::hasColumn('certificates', 'employee_name')) {
                $table->string('employee_name')->nullable()->after('employee_nik');
            }
            if (! Schema::hasColumn('certificates', 'employee_departemen')) {
                $table->string('employee_departemen')->nullable()->after('employee_name');
            }
            if (! Schema::hasColumn('certificates', 'employee_jabatan')) {
                $table->string('employee_jabatan')->nullable()->after('employee_departemen');
            }
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table): void {
            $cols = ['employee_nik', 'employee_name', 'employee_departemen', 'employee_jabatan'];
            $existing = array_values(array_filter($cols, fn (string $c) => Schema::hasColumn('certificates', $c)));
            if ($existing !== []) {
                $table->dropColumn($existing);
            }
        });
    }
};
