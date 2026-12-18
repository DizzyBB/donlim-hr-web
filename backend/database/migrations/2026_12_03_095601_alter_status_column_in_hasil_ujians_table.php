<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE hasil_ujians MODIFY COLUMN status VARCHAR(50) NOT NULL DEFAULT 'selesai_dinilai'");
        }
    }

    public function down(): void
    {
        // Keep varchar to avoid truncating status values
    }
};
