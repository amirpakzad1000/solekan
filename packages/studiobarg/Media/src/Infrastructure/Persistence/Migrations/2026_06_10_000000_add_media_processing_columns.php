<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds processing-pipeline columns and performance indexes to the media table.
 *
 * New columns
 * -----------
 * status        – lifecycle state: pending | processing | ready | failed
 * content_hash  – SHA-256 of the original file for deduplication
 * cdn_url        – optional pre-computed CDN URL (null = derive on the fly)
 *
 * New indexes
 * -----------
 * (model_type, model_id, collection_name) – covers the most common WHERE filter
 * (status, created_at)                     – queue monitoring dashboard queries
 * (content_hash)                           – deduplication lookup
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table) {
            // --- New columns ---
            $table->string('status', 20)->default('pending')->after('order_column');
            $table->string('content_hash', 64)->nullable()->after('status');
            $table->string('cdn_url')->nullable()->after('content_hash');

            // --- Performance indexes ---

            // Drop the narrow 2-column index added by the original migration
            // so we can replace it with the wider 3-column covering index.
            $table->dropIndex(['model_type', 'model_id']);

            $table->index(['model_type', 'model_id', 'collection_name'], 'media_model_collection_index');
            $table->index(['status', 'created_at'], 'media_status_created_index');
            $table->index(['content_hash'], 'media_content_hash_index');
        });
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->dropIndex('media_model_collection_index');
            $table->dropIndex('media_status_created_index');
            $table->dropIndex('media_content_hash_index');

            // Restore the original 2-column index.
            $table->index(['model_type', 'model_id']);

            $table->dropColumn(['status', 'content_hash', 'cdn_url']);
        });
    }
};
