<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->string('issuer')->nullable()->after('certificate_number');
            $table->foreignId('previous_id')->nullable()->after('karyawan_id')->constrained('certificates')->nullOnDelete();
            $table->string('source_file')->nullable()->after('file_path');
            $table->string('import_fingerprint', 64)->nullable()->index()->after('source_file');
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->dropForeign(['previous_id']);
            $table->dropColumn([
                'issuer',
                'previous_id',
                'source_file',
                'import_fingerprint',
            ]);
        });
    }
};
