<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('sprint_items', function (Blueprint $table) {
            if (!Schema::hasColumn('sprint_items', 'description')) {
                $table->text('description')->nullable()->after('title');
            }
            if (!Schema::hasColumn('sprint_items', 'priority')) {
                $table->enum('priority', ['low', 'medium', 'high'])->default('medium')->after('status');
            }
            if (!Schema::hasColumn('sprint_items', 'due_date')) {
                $table->date('due_date')->nullable()->after('priority');
            }
        });
    }

    public function down(): void
    {
        $columns = array_values(array_filter(
            ['description', 'priority', 'due_date'],
            fn (string $column) => Schema::hasColumn('sprint_items', $column)
        ));

        if ($columns !== []) {
            Schema::table('sprint_items', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
