<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additive: article view events for analytics.
     */
    public function up(): void
    {
        if (Schema::hasTable('article_view_events')) {
            return;
        }

        Schema::create('article_view_events', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUuid('article_id')->index()->constrained('articles')->cascadeOnDelete();

            $table->foreignUuid('user_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->string('session_id', 100)->nullable()->index();

            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();

            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['article_id', 'created_at'], 'ave_article_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_view_events');
    }
};
