<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->boolean('is_pinned')->default(false)->after('content_text');
            $table->unsignedInteger('word_count')->default(0)->after('is_pinned');
            $table->unsignedInteger('char_count')->default(0)->after('word_count');
            $table->softDeletes();

            $table->fullText(['title', 'content_text'], 'notes_fulltext_idx');
        });
    }

    public function down(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->dropFullText('notes_fulltext_idx');
            $table->dropSoftDeletes();
            $table->dropColumn(['is_pinned', 'word_count', 'char_count']);
        });
    }
};