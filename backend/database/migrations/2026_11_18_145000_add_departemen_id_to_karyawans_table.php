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
        Schema::table('karyawans', function (Blueprint $table) {
            $table->foreignId('departemen_id')
                ->nullable()
                ->after('jabatan')
                ->constrained('departemens')
                ->nullOnDelete();
        });

        // Migrasi data departemen lama ke foreign key departemen_id
        $departemens = DB::table('departemens')->pluck('id', 'nama');
        foreach ($departemens as $nama => $id) {
            DB::table('karyawans')
                ->where('departemen', $nama)
                ->update(['departemen_id' => $id]);
        }

        // Hapus kolom string lama
        Schema::table('karyawans', function (Blueprint $table) {
            $table->dropColumn('departemen');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('karyawans', function (Blueprint $table) {
            $table->string('departemen')->nullable()->after('jabatan');
        });

        $departemens = DB::table('departemens')->pluck('nama', 'id');
        foreach ($departemens as $id => $nama) {
            DB::table('karyawans')
                ->where('departemen_id', $id)
                ->update(['departemen' => $nama]);
        }

        Schema::table('karyawans', function (Blueprint $table) {
            $table->dropForeign(['departemen_id']);
            $table->dropColumn('departemen_id');
        });
    }
};
