<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_crawl_snapshots', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->char('scope_key', 64);
            $table->timestamp('scanned_at');
            $table->unsignedSmallInteger('observed_count');
            $table->unsignedSmallInteger('complete_count');
            $table->unsignedSmallInteger('html_count');
            $table->string('stop_reason', 40);
            $table->longText('observations');
            $table->index(['scope_key', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_crawl_snapshots');
    }
};
