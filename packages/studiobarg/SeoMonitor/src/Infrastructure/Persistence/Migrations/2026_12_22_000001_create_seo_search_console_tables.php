<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_gsc_days', function (Blueprint $table): void {
            $table->char('property_key', 64);
            $table->date('date');
            $table->unsignedBigInteger('clicks');
            $table->unsignedBigInteger('impressions');
            $table->double('position');
            $table->boolean('pages_limited');
            $table->boolean('queries_limited');
            $table->boolean('page_queries_limited');
            $table->timestamp('synced_at');
            $table->primary(['property_key', 'date'], 'gsc_days_pk');
        });

        Schema::create('seo_gsc_rows', function (Blueprint $table): void {
            $table->char('property_key', 64);
            $table->date('date');
            $table->string('kind', 12);
            $table->char('row_hash', 64);
            $table->char('page_hash', 64)->nullable();
            $table->text('page_url')->nullable();
            $table->char('query_hash', 64)->nullable();
            $table->text('query_text')->nullable();
            $table->unsignedBigInteger('clicks');
            $table->unsignedBigInteger('impressions');
            $table->double('position');
            $table->primary(['property_key', 'date', 'kind', 'row_hash'], 'gsc_rows_pk');
            $table->index(['property_key', 'kind', 'date'], 'gsc_rows_period');
            $table->index(['property_key', 'kind', 'page_hash', 'date'], 'gsc_rows_page');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_gsc_rows');
        Schema::dropIfExists('seo_gsc_days');
    }
};
