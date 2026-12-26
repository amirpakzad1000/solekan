<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('processed_events')) {
            return;
        }

        Schema::create('processed_events', function (Blueprint $table): void {
            $table->id();

            // Unique Event ID coming from EventEnvelope
            $table->string('event_id', 64)->unique();

            // When the event was successfully processed
            $table->timestamp('processed_at');

            // Laravel timestamps (created_at, updated_at)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('processed_events');
    }
};
