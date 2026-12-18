<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_chat_messages', function (Blueprint $table): void {
            if (! Schema::hasColumn('admin_chat_messages', 'reply_to_id')) {
                $table->foreignId('reply_to_id')->nullable()->after('user_id')->constrained('admin_chat_messages')->nullOnDelete();
            }
            if (! Schema::hasColumn('admin_chat_messages', 'forwarded_from_id')) {
                $table->unsignedBigInteger('forwarded_from_id')->nullable()->after('reply_to_id');
            }
            if (! Schema::hasColumn('admin_chat_messages', 'is_pinned')) {
                $table->boolean('is_pinned')->default(false)->after('ref_label');
            }
            if (! Schema::hasColumn('admin_chat_messages', 'pinned_by')) {
                $table->unsignedBigInteger('pinned_by')->nullable()->after('is_pinned');
            }
            if (! Schema::hasColumn('admin_chat_messages', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        if (! Schema::hasTable('admin_chat_message_reactions')) {
            Schema::create('admin_chat_message_reactions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('message_id')->constrained('admin_chat_messages')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('emoji', 16);
                $table->timestamps();

                $table->unique(['message_id', 'user_id', 'emoji']);
            });
        }

        if (! Schema::hasTable('admin_chat_message_stars')) {
            Schema::create('admin_chat_message_stars', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('message_id')->constrained('admin_chat_messages')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['message_id', 'user_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_chat_message_stars');
        Schema::dropIfExists('admin_chat_message_reactions');

        Schema::table('admin_chat_messages', function (Blueprint $table): void {
            if (Schema::hasColumn('admin_chat_messages', 'reply_to_id')) {
                $table->dropConstrainedForeignId('reply_to_id');
            }
            foreach (['forwarded_from_id', 'is_pinned', 'pinned_by', 'deleted_at'] as $col) {
                if (Schema::hasColumn('admin_chat_messages', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
