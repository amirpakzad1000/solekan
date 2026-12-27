<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('notification_messages')) {
            return;
        }

        Schema::create('notification_messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('recipient_id', 64)->index();
            $table->string('channel', 32)->index();
            $table->string('status', 32)->index();
            $table->string('title');
            $table->text('body');
            $table->json('data')->nullable();
            $table->string('recipient_email')->nullable();
            $table->string('recipient_mobile', 32)->nullable();
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamps();

            $table->index(['recipient_id', 'status']);
            $table->index(['recipient_id', 'channel', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_messages');
    }
};
