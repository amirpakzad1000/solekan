<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('article_service', function (Blueprint $table) {
            $table->foreignUuid('article_id')->constrained('articles')->cascadeOnDelete();
            $table->foreignUuid('service_id')->constrained('services')->cascadeOnDelete();
            $table->primary(['article_id', 'service_id']);
            $table->index(['service_id', 'article_id']);
        });

        Schema::create('article_portfolio', function (Blueprint $table) {
            $table->foreignUuid('article_id')->constrained('articles')->cascadeOnDelete();
            $table->foreignUuid('portfolio_id')->constrained('portfolios')->cascadeOnDelete();
            $table->primary(['article_id', 'portfolio_id']);
            $table->index(['portfolio_id', 'article_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_portfolio');
        Schema::dropIfExists('article_service');
    }
};
