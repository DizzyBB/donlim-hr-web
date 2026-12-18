<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table): void {
            if (! Schema::hasColumn('certificates', 'license_name')) {
                $table->string('license_name')->nullable()->after('certification_type');
            }
            if (! Schema::hasColumn('certificates', 'ownership_type')) {
                $table->string('ownership_type', 20)->nullable()->after('certificate_number');
            }
            if (! Schema::hasColumn('certificates', 'mutasi')) {
                $table->string('mutasi')->nullable()->after('issuer');
            }
            if (! Schema::hasColumn('certificates', 'license_number')) {
                $table->string('license_number')->nullable()->after('mutasi');
            }
            if (! Schema::hasColumn('certificates', 'license_issued_at')) {
                $table->date('license_issued_at')->nullable()->after('license_number');
            }
            if (! Schema::hasColumn('certificates', 'license_expires_at')) {
                $table->date('license_expires_at')->nullable()->after('license_issued_at');
            }
            if (! Schema::hasColumn('certificates', 'renewed_from_at')) {
                $table->date('renewed_from_at')->nullable()->after('license_expires_at');
            }
            if (! Schema::hasColumn('certificates', 'renewed_until_at')) {
                $table->date('renewed_until_at')->nullable()->after('renewed_from_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table): void {
            $cols = [
                'license_name',
                'ownership_type',
                'mutasi',
                'license_number',
                'license_issued_at',
                'license_expires_at',
                'renewed_from_at',
                'renewed_until_at',
            ];
            $existing = array_values(array_filter($cols, fn (string $c) => Schema::hasColumn('certificates', $c)));
            if ($existing !== []) {
                $table->dropColumn($existing);
            }
        });
    }
};
