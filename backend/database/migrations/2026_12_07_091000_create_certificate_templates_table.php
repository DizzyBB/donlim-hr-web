<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificate_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->string('description', 500)->nullable();
            $table->string('background_path')->nullable();
            $table->string('orientation', 20)->default('landscape'); // landscape | portrait
            $table->json('layout_config');
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('certificates', function (Blueprint $table): void {
            if (! Schema::hasColumn('certificates', 'certificate_template_id')) {
                $table->foreignId('certificate_template_id')
                    ->nullable()
                    ->after('previous_id')
                    ->constrained('certificate_templates')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table): void {
            if (Schema::hasColumn('certificates', 'certificate_template_id')) {
                $table->dropConstrainedForeignId('certificate_template_id');
            }
        });

        Schema::dropIfExists('certificate_templates');
    }
};
