<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ujian_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ujian_id')->constrained('ujians')->cascadeOnDelete();
            $table->string('token', 50)->index();
            $table->string('keterangan')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->dateTime('masa_berlaku_mulai')->nullable();
            $table->dateTime('masa_berlaku_selesai')->nullable();
            $table->unsignedInteger('kuota_penggunaan')->nullable();
            $table->unsignedInteger('jumlah_digunakan')->default(0);
            $table->timestamps();
        });

        // Migrasikan token yang sudah ada di tabel ujians jika ada
        if (Schema::hasColumn('ujians', 'token')) {
            $ujians = DB::table('ujians')->whereNotNull('token')->where('token', '!=', '')->get();
            foreach ($ujians as $u) {
                DB::table('ujian_tokens')->insert([
                    'ujian_id' => $u->id,
                    'token' => strtoupper(trim($u->token)),
                    'keterangan' => 'Token Bawaan ' . $u->nama_ujian,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ujian_tokens');
    }
};
