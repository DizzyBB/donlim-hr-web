<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE karyawans MODIFY COLUMN role VARCHAR(100) NOT NULL DEFAULT 'Karyawan'");
        }
    }

    public function down(): void
    {
        // Keep varchar to avoid truncating custom role names
    }
};
