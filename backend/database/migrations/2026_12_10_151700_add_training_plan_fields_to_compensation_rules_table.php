<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compensation_rules', function (Blueprint $table): void {
            $table->string('title')->nullable()->change();

            if (! Schema::hasColumn('compensation_rules', 'isi_pelatihan')) {
                $table->string('isi_pelatihan')->nullable()->after('id');
            }
            if (! Schema::hasColumn('compensation_rules', 'materi_ppt')) {
                $table->string('materi_ppt')->nullable()->after('isi_pelatihan');
            }
            if (! Schema::hasColumn('compensation_rules', 'peserta_pelatihan')) {
                $table->string('peserta_pelatihan')->nullable()->after('materi_ppt');
            }
            if (! Schema::hasColumn('compensation_rules', 'durasi_pelatihan')) {
                $table->string('durasi_pelatihan')->nullable()->after('peserta_pelatihan');
            }
            if (! Schema::hasColumn('compensation_rules', 'jumlah_peserta')) {
                $table->unsignedInteger('jumlah_peserta')->nullable()->after('durasi_pelatihan');
            }
            if (! Schema::hasColumn('compensation_rules', 'jumlah_realisasi_peserta')) {
                $table->unsignedInteger('jumlah_realisasi_peserta')->nullable()->after('jumlah_peserta');
            }
            if (! Schema::hasColumn('compensation_rules', 'waktu_pelatihan')) {
                $table->string('waktu_pelatihan')->nullable()->after('jumlah_realisasi_peserta');
            }
            if (! Schema::hasColumn('compensation_rules', 'waktu_realisasi_pelaksanaan')) {
                $table->string('waktu_realisasi_pelaksanaan')->nullable()->after('waktu_pelatihan');
            }
            if (! Schema::hasColumn('compensation_rules', 'anggaran_biaya_juta')) {
                $table->decimal('anggaran_biaya_juta', 12, 2)->nullable()->after('waktu_realisasi_pelaksanaan');
            }
            if (! Schema::hasColumn('compensation_rules', 'departemen_pelaksana')) {
                $table->string('departemen_pelaksana')->nullable()->after('anggaran_biaya_juta');
            }
            if (! Schema::hasColumn('compensation_rules', 'tindak_lanjut_koordinasi')) {
                $table->text('tindak_lanjut_koordinasi')->nullable()->after('departemen_pelaksana');
            }
            if (! Schema::hasColumn('compensation_rules', 'tujuan_pelatihan')) {
                $table->text('tujuan_pelatihan')->nullable()->after('tindak_lanjut_koordinasi');
            }
            if (! Schema::hasColumn('compensation_rules', 'metode_pelatihan')) {
                $table->string('metode_pelatihan')->nullable()->after('tujuan_pelatihan');
            }
            if (! Schema::hasColumn('compensation_rules', 'metode_penilaian')) {
                $table->string('metode_penilaian')->nullable()->after('metode_pelatihan');
            }
            if (! Schema::hasColumn('compensation_rules', 'pelaksanaan')) {
                $table->string('pelaksanaan')->nullable()->after('metode_penilaian');
            }
            if (! Schema::hasColumn('compensation_rules', 'keterangan')) {
                $table->text('keterangan')->nullable()->after('pelaksanaan');
            }
            if (! Schema::hasColumn('compensation_rules', 'jumlah_peserta_ujian')) {
                $table->unsignedInteger('jumlah_peserta_ujian')->nullable()->after('keterangan');
            }
            if (! Schema::hasColumn('compensation_rules', 'jumlah_lulus_ujian')) {
                $table->unsignedInteger('jumlah_lulus_ujian')->nullable()->after('jumlah_peserta_ujian');
            }
        });
    }

    public function down(): void
    {
        Schema::table('compensation_rules', function (Blueprint $table): void {
            $cols = [
                'isi_pelatihan',
                'materi_ppt',
                'peserta_pelatihan',
                'durasi_pelatihan',
                'jumlah_peserta',
                'jumlah_realisasi_peserta',
                'waktu_pelatihan',
                'waktu_realisasi_pelaksanaan',
                'anggaran_biaya_juta',
                'departemen_pelaksana',
                'tindak_lanjut_koordinasi',
                'tujuan_pelatihan',
                'metode_pelatihan',
                'metode_penilaian',
                'pelaksanaan',
                'keterangan',
                'jumlah_peserta_ujian',
                'jumlah_lulus_ujian',
            ];
            $existing = array_values(array_filter($cols, fn (string $c) => Schema::hasColumn('compensation_rules', $c)));
            if ($existing !== []) {
                $table->dropColumn($existing);
            }
        });
    }
};
