<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('notification_tracking_events')) {
            return;
        }

        Schema::create('notification_tracking_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('notification_id')->index();
            $table->enum('event_type', ['open', 'click']);
            $table->text('target_url')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['notification_id', 'event_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_tracking_events');
    }
};
