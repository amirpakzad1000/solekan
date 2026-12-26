<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additive: pivot article_tag (tag_id, article_id) for Article–Tag many-to-many.
     */
    public function up(): void
    {
        if (Schema::hasTable('article_tag')) {
            return;
        }

        Schema::create('article_tag', function (Blueprint $table) {
            $table->foreignUuid('tag_id')->constrained('tags')->cascadeOnDelete();
            $table->foreignUuid('article_id')->constrained('articles')->cascadeOnDelete();

            $table->primary(['tag_id', 'article_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_tag');
    }
};
