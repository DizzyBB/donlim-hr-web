<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kandidats', function (Blueprint $table): void {
            $table->string('sumber_rekrutmen', 120)->nullable()->after('no_hp');
            $table->string('sumber_rekrutmen_lainnya', 150)->nullable()->after('sumber_rekrutmen');
            $table->string('jenis_kelamin', 30)->nullable()->after('sumber_rekrutmen_lainnya');
            $table->string('tempat_lahir', 120)->nullable()->after('jenis_kelamin');
            $table->date('tanggal_lahir')->nullable()->after('tempat_lahir');
            $table->string('status_pernikahan', 60)->nullable()->after('tanggal_lahir');
            $table->string('kontak_darurat', 200)->nullable()->after('status_pernikahan');
            $table->string('ketersediaan_mulai_bekerja', 80)->nullable()->after('kontak_darurat');
            $table->string('kesediaan_kerja_shift', 50)->nullable()->after('ketersediaan_mulai_bekerja');
            $table->string('ketersediaan_relokasi', 80)->nullable()->after('kesediaan_kerja_shift');
            $table->string('sim', 100)->nullable()->after('ketersediaan_relokasi');
            $table->text('organisasi')->nullable()->after('sim');
            $table->text('prestasi')->nullable()->after('organisasi');
            $table->text('pengalaman_proyek')->nullable()->after('prestasi');

            $table->json('alamat_ktp')->nullable()->after('domisili');
            $table->boolean('domisili_sama_ktp')->default(true)->after('alamat_ktp');
            $table->json('alamat_domisili')->nullable()->after('domisili_sama_ktp');

            $table->json('riwayat_pendidikan')->nullable()->after('pendidikan');
            $table->json('riwayat_pekerjaan')->nullable()->after('pengalaman');
            $table->json('keahlian')->nullable()->after('riwayat_pekerjaan');
            $table->json('bahasa')->nullable()->after('keahlian');
            $table->json('sertifikasi')->nullable()->after('bahasa');
            $table->json('pelatihan')->nullable()->after('sertifikasi');
        });
    }

    public function down(): void
    {
        Schema::table('kandidats', function (Blueprint $table): void {
            $table->dropColumn([
                'sumber_rekrutmen',
                'sumber_rekrutmen_lainnya',
                'jenis_kelamin',
                'tempat_lahir',
                'tanggal_lahir',
                'status_pernikahan',
                'kontak_darurat',
                'ketersediaan_mulai_bekerja',
                'kesediaan_kerja_shift',
                'ketersediaan_relokasi',
                'sim',
                'organisasi',
                'prestasi',
                'pengalaman_proyek',
                'alamat_ktp',
                'domisili_sama_ktp',
                'alamat_domisili',
                'riwayat_pendidikan',
                'riwayat_pekerjaan',
                'keahlian',
                'bahasa',
                'sertifikasi',
                'pelatihan',
            ]);
        });
    }
};
