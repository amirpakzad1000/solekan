<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_internal_link_reports', function (Blueprint $table): void {
            $table->char('scope_key', 64)->primary();
            $table->longText('report');
            $table->timestamp('scanned_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_internal_link_reports');
    }
};
