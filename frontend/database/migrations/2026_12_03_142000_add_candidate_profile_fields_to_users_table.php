<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nik', 16)->nullable()->unique()->after('email');
            $table->string('no_hp', 50)->nullable()->after('nik');
            $table->string('domisili', 150)->nullable()->after('no_hp');
            $table->string('pendidikan', 100)->nullable()->after('domisili');
            $table->text('pengalaman')->nullable()->after('pendidikan');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['nik', 'no_hp', 'domisili', 'pendidikan', 'pengalaman']);
        });
    }
};
