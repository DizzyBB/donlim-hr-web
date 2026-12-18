<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kandidats', function (Blueprint $table): void {
            $columns = [
                'cv_path',
                'surat_lamaran_path',
                'ktp_path',
                'kk_path',
                'ijazah_path',
                'pas_foto_path',
                'skck_path',
                'npwp_bpjs_path',
            ];

            foreach ($columns as $col) {
                if (! Schema::hasColumn('kandidats', $col)) {
                    $table->string($col)->nullable();
                }
            }

            if (! Schema::hasColumn('kandidats', 'keterangan_berkas')) {
                $table->text('keterangan_berkas')->nullable();
            }

            if (! Schema::hasColumn('kandidats', 'berkas_updated_at')) {
                $table->timestamp('berkas_updated_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('kandidats', function (Blueprint $table): void {
            $columns = [
                'cv_path',
                'surat_lamaran_path',
                'ktp_path',
                'kk_path',
                'ijazah_path',
                'pas_foto_path',
                'skck_path',
                'npwp_bpjs_path',
                'keterangan_berkas',
                'berkas_updated_at',
            ];

            $existing = array_filter($columns, fn (string $c): bool => Schema::hasColumn('kandidats', $c));
            if ($existing !== []) {
                $table->dropColumn($existing);
            }
        });
    }
};
