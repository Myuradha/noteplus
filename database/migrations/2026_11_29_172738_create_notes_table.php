<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('folder_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 255)->default('Tanpa Judul');
            $table->mediumText('content_html');
            $table->mediumText('content_text');
            $table->unsignedInteger('word_count')->default(0);
            $table->unsignedInteger('char_count')->default(0);
            $table->boolean('is_pinned')->default(false);
            $table->enum('status', ['active', 'archived', 'trashed'])->default('active');
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status', 'is_pinned', 'updated_at'], 'idx_notes_user_list');
            $table->index(['user_id', 'folder_id', 'status'], 'idx_notes_user_folder');
            $table->index(['status', 'deleted_at'], 'idx_notes_trash_cleanup');
            $table->fullText(['title', 'content_text'], 'ft_notes_search');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notes');
    }
};