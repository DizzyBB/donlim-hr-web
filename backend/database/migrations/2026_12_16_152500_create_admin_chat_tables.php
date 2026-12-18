<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admin_chat_rooms')) {
            Schema::create('admin_chat_rooms', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 120)->nullable();
                $table->string('slug', 140)->nullable()->unique();
                $table->string('type', 20)->default('channel'); // channel | dm
                $table->string('description', 255)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('admin_chat_participants')) {
            Schema::create('admin_chat_participants', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('room_id')->constrained('admin_chat_rooms')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamp('last_read_at')->nullable();
                $table->timestamps();

                $table->unique(['room_id', 'user_id']);
            });
        }

        if (! Schema::hasTable('admin_chat_messages')) {
            Schema::create('admin_chat_messages', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('room_id')->constrained('admin_chat_rooms')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->text('body')->nullable();
                $table->string('attachment_path')->nullable();
                $table->string('attachment_name')->nullable();
                $table->string('attachment_mime', 120)->nullable();
                $table->string('ref_type', 40)->nullable();
                $table->unsignedBigInteger('ref_id')->nullable();
                $table->string('ref_label')->nullable();
                $table->timestamps();

                $table->index(['room_id', 'id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_chat_messages');
        Schema::dropIfExists('admin_chat_participants');
        Schema::dropIfExists('admin_chat_rooms');
    }
};
