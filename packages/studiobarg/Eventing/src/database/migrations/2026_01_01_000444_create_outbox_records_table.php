<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('outbox_records')) {
            return;
        }

        Schema::create('outbox_records', function (Blueprint $table): void {
            $table->id();
            $table->string('event_name', 200);
            $table->string('version', 10);
            $table->longText('payload');
            $table->dateTime('occurred_at');
            $table->dateTime('processing_at')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->dateTime('failed_at')->nullable();
            $table->longText('stack_trace')->nullable();
            $table->unsignedInteger('attempts')->default(0);
            $table->string('status', 20)->default('pending'); // pending|processing|published|failed|dead
            $table->dateTime('available_at')->nullable();
            $table->longText('fail_reason')->nullable();
            $table->timestamps();

            // Composite index for the hot query path used by OutboxRecordRepository::reserveBatch()
            // and fetchPendingBatch(): WHERE status IN (...) AND attempts < N AND available_at <= NOW()
            $table->index(['status', 'available_at', 'attempts'], 'outbox_processing_idx');

            // Separate index for releaseStuck(): WHERE status = 'processing' AND processing_at < ...
            $table->index(['status', 'processing_at'], 'outbox_stuck_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outbox_records');
    }
};
