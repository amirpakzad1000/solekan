<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('portfolio_sections', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('portfolio_id')
                ->constrained('portfolios')
                ->cascadeOnDelete();
            $table->string('type', 50);
            $table->string('image')->nullable();
            $table->string('video_url', 2048)->nullable();
            $table->json('metadata')->nullable();
            $table->integer('order')->default(0);
            $table->integer('status')->default(1);
            $table->timestamps();

            $table->index('portfolio_id');
            $table->index(['portfolio_id', 'order']);
        });

        Schema::create('portfolio_section_translations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('section_id')
                ->constrained('portfolio_sections')
                ->cascadeOnDelete();
            $table->string('locale', 10);
            $table->string('title', 255);
            $table->text('content')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['section_id', 'locale']);
            $table->index('locale');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolio_section_translations');
        Schema::dropIfExists('portfolio_sections');
    }
};

