<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table): void {
            $table->text('file_path')->nullable()->change();
        });

        // Normalisasi nilai single-path lama menjadi JSON array agar kompatibel dengan multiple upload
        DB::table('certificates')
            ->whereNotNull('file_path')
            ->where('file_path', '!=', '')
            ->orderBy('id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    $raw = trim((string) $row->file_path);
                    if ($raw === '' || str_starts_with($raw, '[')) {
                        continue;
                    }
                    DB::table('certificates')
                        ->where('id', $row->id)
                        ->update(['file_path' => json_encode([$raw], JSON_UNESCAPED_SLASHES)]);
                }
            });
    }

    public function down(): void
    {
        // Biarkan kolom text agar tidak memotong data multi-file yang sudah tersimpan
    }
};
