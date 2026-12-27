<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_action_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('scope', 10);
            $table->char('scope_key', 64);
            $table->char('fingerprint', 64);
            $table->string('kind', 32);
            $table->text('target');
            $table->string('label', 255);
            $table->text('url')->nullable();
            $table->char('url_hash', 64)->nullable();
            $table->unsignedTinyInteger('priority');
            $table->string('status', 20)->default('open');
            $table->json('evidence');
            $table->json('baseline')->nullable();
            $table->timestamp('first_detected_at');
            $table->timestamp('last_detected_at');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('updated_by', 64)->nullable();
            $table->timestamps();
            $table->unique(['scope_key', 'fingerprint'], 'seo_actions_dedup');
            $table->index(['scope_key', 'status', 'priority'], 'seo_actions_status_priority');
            $table->index(['scope_key', 'url_hash'], 'seo_actions_url');
        });

        Schema::create('seo_action_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('action_id')->constrained('seo_action_items')->cascadeOnDelete();
            $table->string('from_status', 20);
            $table->string('to_status', 20);
            $table->string('actor_id', 64);
            $table->text('note')->nullable();
            $table->json('details')->nullable();
            $table->timestamp('created_at');
            $table->index(['action_id', 'created_at'], 'seo_action_events_history');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_action_events');
        Schema::dropIfExists('seo_action_items');
    }
};
