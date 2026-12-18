<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kandidats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('nik', 16)->unique();
            $table->string('no_hp', 50)->nullable();
            $table->string('domisili', 150)->nullable();
            $table->string('pendidikan', 100)->nullable();
            $table->text('pengalaman')->nullable();
            $table->timestamps();
        });

        // Pindahkan data kandidat yang sempat tersimpan di tabel users (jika ada)
        if (Schema::hasColumn('users', 'nik')) {
            $existing = DB::table('users')
                ->whereNotNull('nik')
                ->where('nik', '!=', '')
                ->get(['id', 'nik', 'no_hp', 'domisili', 'pendidikan', 'pengalaman', 'created_at', 'updated_at']);

            foreach ($existing as $row) {
                DB::table('kandidats')->insert([
                    'user_id' => $row->id,
                    'nik' => $row->nik,
                    'no_hp' => $row->no_hp,
                    'domisili' => $row->domisili,
                    'pendidikan' => $row->pendidikan,
                    'pengalaman' => $row->pengalaman,
                    'created_at' => $row->created_at ?? now(),
                    'updated_at' => $row->updated_at ?? now(),
                ]);
            }

            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique('users_nik_unique');
                $table->dropColumn(['nik', 'no_hp', 'domisili', 'pendidikan', 'pengalaman']);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'nik')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('nik', 16)->nullable()->unique()->after('email');
                $table->string('no_hp', 50)->nullable()->after('nik');
                $table->string('domisili', 150)->nullable()->after('no_hp');
                $table->string('pendidikan', 100)->nullable()->after('domisili');
                $table->text('pengalaman')->nullable()->after('pendidikan');
            });
        }

        Schema::dropIfExists('kandidats');
    }
};
