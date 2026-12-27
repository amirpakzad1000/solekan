<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_monitor_alerts', function (Blueprint $table): void {
            $table->string('id', 64)->primary();

            // Polymorphic link to affected model (nullable for system-wide alerts)
            $table->string('seoable_type')->nullable();
            $table->string('seoable_id', 64)->nullable();

            $table->string('type');
            $table->string('severity');
            $table->text('message');
            $table->json('metadata')->nullable();
            $table->timestamp('detected_at');
            $table->timestamps();

            $table->index(['seoable_type', 'seoable_id']);
            $table->index('detected_at');
            $table->index('severity');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_monitor_alerts');
    }
};
