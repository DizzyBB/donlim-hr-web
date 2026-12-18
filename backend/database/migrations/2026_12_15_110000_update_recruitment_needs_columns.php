<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recruitment_needs', function (Blueprint $table): void {
            $table->date('tanggal')->nullable()->after('status');
            $table->string('departemen_nama', 150)->nullable()->after('departemen_id');
            $table->string('manager_perekrutan', 150)->nullable()->after('posisi');
            $table->string('sumber_perekrutan', 150)->nullable()->after('jumlah_dibutuhkan');
            $table->string('urgensi', 60)->nullable()->after('sumber_perekrutan');
            $table->string('kemampuan_bahasa_mandarin', 100)->nullable()->after('urgensi');
            $table->string('kemampuan_berbahasa', 150)->nullable()->after('kemampuan_bahasa_mandarin');
            $table->string('pendidikan_minimal', 100)->nullable()->after('kemampuan_berbahasa');
            $table->unsignedInteger('usia_maksimal')->nullable()->after('pendidikan_minimal');
            $table->text('keterampilan_kunci')->nullable()->after('usia_maksimal');
            $table->string('persyaratan_jurusan', 200)->nullable()->after('keterampilan_kunci');
            $table->text('persyaratan_posisi')->nullable()->after('persyaratan_jurusan');
            $table->date('perkiraan_datang')->nullable()->after('persyaratan_posisi');
            $table->text('tanggung_jawab')->nullable()->after('perkiraan_datang');
            $table->string('kisaran_gaji', 150)->nullable()->after('tanggung_jawab');
            $table->string('pewawancara_user', 150)->nullable()->after('kisaran_gaji');
            $table->unsignedInteger('jumlah_sudah_selesai')->default(0)->after('pewawancara_user');
            $table->date('waktu_kedatangan')->nullable()->after('jumlah_sudah_selesai');
            $table->date('waktu_datang_sebenarnya')->nullable()->after('waktu_kedatangan');
            $table->string('status_rekrutmen', 100)->nullable()->after('waktu_datang_sebenarnya');
            $table->string('pemohon', 150)->nullable()->after('status_rekrutmen');
            $table->string('kepala_unit', 150)->nullable()->after('pemohon');
            $table->string('persetujuan_kepala_unit', 60)->nullable()->after('kepala_unit');
            $table->string('tipe_personil', 100)->nullable()->after('persetujuan_kepala_unit');
            $table->unsignedInteger('jumlah_onboarding')->default(0)->after('tipe_personil');
            $table->unsignedInteger('kekurangan')->default(0)->after('jumlah_onboarding');
            $table->text('keterangan')->nullable()->after('kekurangan');
            $table->string('lokasi_kerja', 200)->nullable()->after('keterangan');
            $table->string('pic_hr', 150)->nullable()->after('pic_user_id');
            $table->text('alasan_rekrutmen')->nullable()->after('alasan');
            $table->text('deskripsi_pekerjaan')->nullable()->after('alasan_rekrutmen');
        });
    }

    public function down(): void
    {
        Schema::table('recruitment_needs', function (Blueprint $table): void {
            $table->dropColumn([
                'tanggal',
                'departemen_nama',
                'manager_perekrutan',
                'sumber_perekrutan',
                'urgensi',
                'kemampuan_bahasa_mandarin',
                'kemampuan_berbahasa',
                'pendidikan_minimal',
                'usia_maksimal',
                'keterampilan_kunci',
                'persyaratan_jurusan',
                'persyaratan_posisi',
                'perkiraan_datang',
                'tanggung_jawab',
                'kisaran_gaji',
                'pewawancara_user',
                'jumlah_sudah_selesai',
                'waktu_kedatangan',
                'waktu_datang_sebenarnya',
                'status_rekrutmen',
                'pemohon',
                'kepala_unit',
                'persetujuan_kepala_unit',
                'tipe_personil',
                'jumlah_onboarding',
                'kekurangan',
                'keterangan',
                'lokasi_kerja',
                'pic_hr',
                'alasan_rekrutmen',
                'deskripsi_pekerjaan',
            ]);
        });
    }
};
