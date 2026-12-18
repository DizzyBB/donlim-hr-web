<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('training_agreements', function (Blueprint $table): void {
            if (! Schema::hasColumn('training_agreements', 'employee_nik')) {
                $table->string('employee_nik')->nullable()->after('employee_name');
            }
            if (! Schema::hasColumn('training_agreements', 'departemen')) {
                $table->string('departemen')->nullable()->after('employee_nik');
            }
            if (! Schema::hasColumn('training_agreements', 'jabatan')) {
                $table->string('jabatan')->nullable()->after('departemen');
            }
            if (! Schema::hasColumn('training_agreements', 'tanggal_pelatihan')) {
                $table->date('tanggal_pelatihan')->nullable()->after('training_title');
            }
            if (! Schema::hasColumn('training_agreements', 'lama_kontrak')) {
                $table->string('lama_kontrak')->nullable()->after('training_cost');
            }
            if (! Schema::hasColumn('training_agreements', 'tanggal_resign')) {
                $table->date('tanggal_resign')->nullable()->after('end_date');
            }
            if (! Schema::hasColumn('training_agreements', 'lama_kontrak_berjalan')) {
                $table->string('lama_kontrak_berjalan')->nullable()->after('tanggal_resign');
            }
            if (! Schema::hasColumn('training_agreements', 'persen_kompensasi')) {
                $table->decimal('persen_kompensasi', 5, 2)->nullable()->after('lama_kontrak_berjalan');
            }
            if (! Schema::hasColumn('training_agreements', 'jumlah_kompensasi')) {
                $table->decimal('jumlah_kompensasi', 15, 2)->nullable()->after('persen_kompensasi');
            }
            if (! Schema::hasColumn('training_agreements', 'status_pembayaran_kompensasi')) {
                $table->string('status_pembayaran_kompensasi')->nullable()->after('jumlah_kompensasi');
            }
            if (! Schema::hasColumn('training_agreements', 'cara_pembayaran')) {
                $table->string('cara_pembayaran')->nullable()->after('status_pembayaran_kompensasi');
            }
            if (! Schema::hasColumn('training_agreements', 'alasan_resign')) {
                $table->text('alasan_resign')->nullable()->after('cara_pembayaran');
            }
            if (! Schema::hasColumn('training_agreements', 'bukti_pembayaran_path')) {
                $table->string('bukti_pembayaran_path')->nullable()->after('alasan_resign');
            }
            if (! Schema::hasColumn('training_agreements', 'surat_pemberitahuan_path')) {
                $table->string('surat_pemberitahuan_path')->nullable()->after('bukti_pembayaran_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('training_agreements', function (Blueprint $table): void {
            $cols = [
                'employee_nik',
                'departemen',
                'jabatan',
                'tanggal_pelatihan',
                'lama_kontrak',
                'tanggal_resign',
                'lama_kontrak_berjalan',
                'persen_kompensasi',
                'jumlah_kompensasi',
                'status_pembayaran_kompensasi',
                'cara_pembayaran',
                'alasan_resign',
                'bukti_pembayaran_path',
                'surat_pemberitahuan_path',
            ];
            $existing = array_values(array_filter($cols, fn (string $c) => Schema::hasColumn('training_agreements', $c)));
            if ($existing !== []) {
                $table->dropColumn($existing);
            }
        });
    }
};
