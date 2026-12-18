<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compensation_rules', function (Blueprint $table): void {
            if (! Schema::hasColumn('compensation_rules', 'persen_kompensasi')) {
                $table->decimal('persen_kompensasi', 5, 2)->nullable()->after('id');
            }
            if (! Schema::hasColumn('compensation_rules', 'jumlah_kompensasi')) {
                $table->decimal('jumlah_kompensasi', 15, 2)->nullable()->after('persen_kompensasi');
            }
            if (! Schema::hasColumn('compensation_rules', 'status_pembayaran_kompensasi')) {
                $table->string('status_pembayaran_kompensasi')->nullable()->after('jumlah_kompensasi');
            }
            if (! Schema::hasColumn('compensation_rules', 'cara_pembayaran')) {
                $table->string('cara_pembayaran')->nullable()->after('status_pembayaran_kompensasi');
            }
            if (! Schema::hasColumn('compensation_rules', 'alasan_resign')) {
                $table->text('alasan_resign')->nullable()->after('cara_pembayaran');
            }
            if (! Schema::hasColumn('compensation_rules', 'bukti_pembayaran_path')) {
                $table->string('bukti_pembayaran_path')->nullable()->after('alasan_resign');
            }
            if (! Schema::hasColumn('compensation_rules', 'surat_pemberitahuan_path')) {
                $table->string('surat_pemberitahuan_path')->nullable()->after('bukti_pembayaran_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('compensation_rules', function (Blueprint $table): void {
            $cols = [
                'persen_kompensasi',
                'jumlah_kompensasi',
                'status_pembayaran_kompensasi',
                'cara_pembayaran',
                'alasan_resign',
                'bukti_pembayaran_path',
                'surat_pemberitahuan_path',
            ];
            $existing = array_values(array_filter($cols, fn (string $c) => Schema::hasColumn('compensation_rules', $c)));
            if ($existing !== []) {
                $table->dropColumn($existing);
            }
        });
    }
};
