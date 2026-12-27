<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_gsc_inspections', function (Blueprint $table): void {
            $table->char('property_key', 64);
            $table->char('url_hash', 64);
            $table->text('url');
            $table->boolean('managed')->default(false);
            $table->string('context')->nullable();
            $table->string('status', 20)->nullable();
            $table->string('verdict', 128)->nullable();
            $table->text('coverage_state')->nullable();
            $table->string('indexing_state', 128)->nullable();
            $table->string('robots_txt_state', 128)->nullable();
            $table->string('page_fetch_state', 128)->nullable();
            $table->string('last_crawl_time', 128)->nullable();
            $table->text('google_canonical')->nullable();
            $table->text('user_canonical')->nullable();
            $table->string('crawled_as', 128)->nullable();
            $table->boolean('canonical_mismatch')->default(false);
            $table->unsignedTinyInteger('alert_mask')->default(0);
            $table->timestamp('checked_at')->nullable();
            $table->timestamp('last_attempted_at')->nullable();
            $table->uuid('attempt_id')->nullable();
            $table->string('last_error')->nullable();
            $table->primary(['property_key', 'url_hash'], 'gsc_inspections_pk');
            $table->index(['property_key', 'managed', 'last_attempted_at'], 'gsc_inspections_due');
            $table->index(['property_key', 'status', 'checked_at'], 'gsc_inspections_status');
        });

        Schema::create('seo_gsc_inspection_usage', function (Blueprint $table): void {
            $table->char('property_key', 64);
            $table->date('quota_day');
            $table->unsignedInteger('attempts')->default(0);
            $table->primary(['property_key', 'quota_day'], 'gsc_inspection_usage_pk');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_gsc_inspection_usage');
        Schema::dropIfExists('seo_gsc_inspections');
    }
};
