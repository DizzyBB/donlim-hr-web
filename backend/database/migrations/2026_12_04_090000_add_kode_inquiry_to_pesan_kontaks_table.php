<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesan_kontaks', function (Blueprint $table) {
            $table->string('kode_inquiry', 40)->nullable()->unique()->after('id');
        });

        $existing = DB::table('pesan_kontaks')->whereNull('kode_inquiry')->get(['id', 'created_at']);
        foreach ($existing as $row) {
            $date = $row->created_at
                ? date('Ymd', strtotime((string) $row->created_at))
                : now('Asia/Jakarta')->format('Ymd');
            DB::table('pesan_kontaks')
                ->where('id', $row->id)
                ->update([
                    'kode_inquiry' => 'INQ-'.$date.'-'.strtoupper(Str::random(5)),
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('pesan_kontaks', function (Blueprint $table) {
            $table->dropUnique(['kode_inquiry']);
            $table->dropColumn('kode_inquiry');
        });
    }
};
