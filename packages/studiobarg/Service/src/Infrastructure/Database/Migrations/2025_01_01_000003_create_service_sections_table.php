<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additive: tags table for article tagging (used by Article Tag model + article_tag pivot).
     */
    public function up(): void
    {
        // Migration: Create Service Sections Table
        Schema::create('service_sections', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('service_id');

            $table->string('type'); // hero, text_image, features_grid, etc.
            $table->integer('order')->default(0);
            $table->boolean('is_active')->default(true);

            $table->string('image')->nullable();
            $table->string('video_url')->nullable();
            $table->json('settings')->nullable(); // برای تنظیمات کاستوم UI

            $table->timestamps();
            $table->foreign('service_id')->references('id')->on('services')->onDelete('cascade');
        });

// Migration: Create Service Section Translations Table
        Schema::create('service_section_translations', function (Blueprint $table) {
            $table->id();
            $table->uuid('service_section_id');
            $table->string('locale')->index();

            $table->string('title')->nullable();
            $table->string('subtitle')->nullable();
            $table->longText('description')->nullable();
            $table->string('button_text')->nullable();
            $table->string('button_link')->nullable();

            $table->unique(['service_section_id', 'locale'], 'section_locale_unique');
            $table->foreign('service_section_id')->references('id')->on('service_sections')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_section_translations');
        Schema::dropIfExists('service_sections');
    }
};
