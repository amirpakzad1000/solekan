<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additive: indexes for scheduled_at, is_featured.
     */
    public function up(): void
    {
        if (!Schema::hasTable('articles')) {
            return;
        }

        Schema::table('articles', function (Blueprint $table) {
            if (Schema::hasColumn('articles', 'scheduled_at') && $this->indexNotExists('articles', 'articles_scheduled_at_index')) {
                $table->index('scheduled_at', 'articles_scheduled_at_index');
            }
            if (Schema::hasColumn('articles', 'is_featured') && $this->indexNotExists('articles', 'articles_is_featured_index')) {
                $table->index('is_featured', 'articles_is_featured_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropIndex('articles_scheduled_at_index');
            $table->dropIndex('articles_is_featured_index');
        });
    }

    private function indexNotExists(string $table, string $name): bool
    {
        $indexes = Schema::getIndexes($table);
        foreach ($indexes as $idx) {
            if (($idx['name'] ?? '') === $name) {
                return false;
            }
        }
        return true;
    }
};
