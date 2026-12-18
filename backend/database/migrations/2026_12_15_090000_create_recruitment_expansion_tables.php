<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('recruitment_sources')) {
            Schema::create('recruitment_sources', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('code', 50)->nullable()->unique();
                $table->string('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });

            $now = now();
            DB::table('recruitment_sources')->insert([
                ['name' => 'Website Perusahaan', 'code' => 'WEB', 'description' => 'Portal karier resmi PT Donlim', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'JobStreet', 'code' => 'JOBSTREET', 'description' => 'Portal lowongan JobStreet', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Glints', 'code' => 'GLINTS', 'description' => 'Portal lowongan Glints', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'LinkedIn', 'code' => 'LINKEDIN', 'description' => 'Jaringan profesional LinkedIn', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Disnaker', 'code' => 'DISNAKER', 'description' => 'Dinas Tenaga Kerja setempat', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Kemitraan Kampus / SMK', 'code' => 'KAMPUS', 'description' => 'BKK SMK & pusat karier kampus', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Referensi Karyawan', 'code' => 'REFERRAL', 'description' => 'Rekomendasi karyawan internal', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Walk-in / Job Fair', 'code' => 'WALKIN', 'description' => 'Lamaran langsung & bursa kerja', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (! Schema::hasTable('recruitment_needs')) {
            Schema::create('recruitment_needs', function (Blueprint $table): void {
                $table->id();
                $table->string('kode_kebutuhan', 50)->unique();
                $table->foreignId('departemen_id')->nullable()->constrained('departemens')->nullOnDelete();
                $table->foreignId('jabatan_id')->nullable()->constrained('jabatans')->nullOnDelete();
                $table->string('posisi');
                $table->unsignedInteger('jumlah_dibutuhkan')->default(1);
                $table->unsignedInteger('jumlah_terpenuhi')->default(0);
                $table->string('alasan', 50)->default('penambahan'); // penggantian, penambahan, proyek_baru
                $table->string('prioritas', 30)->default('normal'); // rendah, normal, tinggi, mendesak
                $table->date('target_tanggal_join')->nullable();
                $table->decimal('estimasi_gaji', 15, 2)->nullable();
                $table->text('kualifikasi')->nullable();
                $table->text('catatan')->nullable();
                $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('pic_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status', 30)->default('pending'); // draft, pending, approved, in_progress, fulfilled, rejected
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->foreignId('lowongan_id')->nullable()->constrained('lowongans')->nullOnDelete();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('interviews')) {
            Schema::create('interviews', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lamaran_id')->constrained('lamarans')->cascadeOnDelete();
                $table->string('tahap', 30)->default('hr'); // hr, user, direksi, final
                $table->dateTime('scheduled_at');
                $table->string('mode', 20)->default('offline'); // offline, online
                $table->string('location_or_link')->nullable();
                $table->foreignId('interviewer_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('interviewer_name')->nullable();
                $table->decimal('skor_teknis', 5, 2)->nullable();
                $table->decimal('skor_komunikasi', 5, 2)->nullable();
                $table->decimal('skor_sikap', 5, 2)->nullable();
                $table->decimal('skor_total', 5, 2)->nullable();
                $table->string('rekomendasi', 30)->default('menunggu'); // menunggu, direkomendasikan, dipertimbangkan, tidak_direkomendasikan
                $table->string('status', 30)->default('terjadwal'); // terjadwal, selesai, dijadwal_ulang, tidak_hadir, dibatalkan
                $table->text('catatan')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('offerings')) {
            Schema::create('offerings', function (Blueprint $table): void {
                $table->id();
                $table->string('kode_offering', 50)->unique();
                $table->foreignId('lamaran_id')->constrained('lamarans')->cascadeOnDelete();
                $table->string('posisi');
                $table->foreignId('departemen_id')->nullable()->constrained('departemens')->nullOnDelete();
                $table->string('jenis_kontrak', 30)->default('PKWT'); // PKWT, PKWTT, Magang
                $table->unsignedInteger('lama_kontrak_bulan')->nullable();
                $table->decimal('gaji_pokok', 15, 2)->default(0);
                $table->decimal('tunjangan', 15, 2)->default(0);
                $table->decimal('total_kompensasi', 15, 2)->default(0);
                $table->date('tanggal_mulai_kerja')->nullable();
                $table->date('berlaku_sampai')->nullable();
                $table->string('lokasi_kerja')->default('PT Donlim Technology Indonesia — JIPS Demak, Jawa Tengah');
                $table->text('catatan')->nullable();
                $table->string('status', 30)->default('draft'); // draft, dikirim, diterima, ditolak, kedaluwarsa
                $table->timestamp('responded_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('onboardings')) {
            Schema::create('onboardings', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('karyawan_id')->nullable()->constrained('karyawans')->nullOnDelete();
                $table->foreignId('lamaran_id')->nullable()->constrained('lamarans')->nullOnDelete();
                $table->foreignId('offering_id')->nullable()->constrained('offerings')->nullOnDelete();
                $table->string('nama_karyawan');
                $table->string('posisi')->nullable();
                $table->date('tanggal_mulai')->nullable();
                $table->foreignId('pic_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status', 30)->default('belum_mulai'); // belum_mulai, berjalan, selesai
                $table->json('checklist')->nullable();
                $table->unsignedTinyInteger('progress_percent')->default(0);
                $table->text('catatan')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('news_posts')) {
            Schema::create('news_posts', function (Blueprint $table): void {
                $table->id();
                $table->string('title');
                $table->string('slug')->unique();
                $table->string('category', 60)->default('Perusahaan');
                $table->text('excerpt')->nullable();
                $table->longText('content');
                $table->string('cover_image')->nullable();
                $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('is_published')->default(true);
                $table->timestamp('published_at')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('system_settings')) {
            Schema::create('system_settings', function (Blueprint $table): void {
                $table->id();
                $table->string('key', 100)->unique();
                $table->string('group', 50)->default('general');
                $table->string('label')->nullable();
                $table->text('value')->nullable();
                $table->boolean('is_secret')->default(false);
                $table->string('type', 30)->default('string');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('integration_logs')) {
            Schema::create('integration_logs', function (Blueprint $table): void {
                $table->id();
                $table->string('channel', 40); // feishu, email, gemini, retention
                $table->string('event', 100);
                $table->string('recipient')->nullable();
                $table->string('status', 20)->default('success'); // success, failed
                $table->json('payload')->nullable();
                $table->text('response')->nullable();
                $table->text('error_message')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_logs');
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('news_posts');
        Schema::dropIfExists('onboardings');
        Schema::dropIfExists('offerings');
        Schema::dropIfExists('interviews');
        Schema::dropIfExists('recruitment_needs');
        Schema::dropIfExists('recruitment_sources');
    }
};
