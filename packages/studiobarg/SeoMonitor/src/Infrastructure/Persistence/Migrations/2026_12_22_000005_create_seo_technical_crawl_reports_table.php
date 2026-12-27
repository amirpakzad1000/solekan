<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_technical_crawl_reports', function (Blueprint $table): void {
            $table->char('scope_key', 64)->primary();
            $table->longText('report')->nullable();
            $table->timestamp('scanned_at')->nullable();
            $table->uuid('run_token')->nullable();
            $table->timestamp('lease_until')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_technical_crawl_reports');
    }
};
