<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_revisions', function (Blueprint $table) {
            // --- Identity ---
            $table->uuid('id')->primary();

            // --- Relation ---
            $table->uuid('article_id');
            $table->foreign('article_id')->references('id')->on('articles')->cascadeOnDelete();

            // --- Snapshot of article_translations fields at time of revision ---
            // snapshot JSON should include: title, slug, body_html, body_delta,
            // excerpt, short_description, seo_title, seo_description, seo_keywords
            $table->string('locale', 10)->nullable(); // which locale this revision belongs to
            $table->json('snapshot')->nullable();

            // --- Meta ---
            $table->string('change_summary', 500)->nullable();

            $table->uuid('created_by')->nullable();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();

            $table->timestamp('created_at')->useCurrent()->index();

            // --- Indexes ---
            $table->index(['article_id', 'created_at'], 'ar_article_created_idx');
            $table->index(['article_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_revisions');
    }
};
