<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
 public function up(): void
    {
        Schema::create('article_translations', function (Blueprint $table) {
            // --- Identity ---
            $table->uuid('id')->primary();
            // --- Relation ---
            $table->uuid('article_id');
            $table->foreign('article_id')->references('id')->on('articles')->cascadeOnDelete();

            // --- Locale ---
            $table->string('locale', 10)->index();

            // --- Translatable content ---
            $table->string('title');
            $table->text('short_description')->nullable();
            $table->longText('body_html')->nullable();
            $table->json('body_delta')->nullable();
            $table->text('excerpt')->nullable();

            // --- Translation metadata ---
            $table->string('translation_status', 20)->default('draft');
            $table->string('translation_provider', 50)->default('manual');

            $table->uuid('translated_by')->nullable();
            $table->foreign('translated_by')->references('id')->on('users')->nullOnDelete();

            $table->timestamp('translated_at')->nullable();

            $table->timestamps();

            // --- Unique & Indexes ---
            $table->unique(['article_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_translations');
    }
};
