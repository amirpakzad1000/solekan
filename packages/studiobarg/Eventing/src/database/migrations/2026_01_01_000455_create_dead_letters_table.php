<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dead_letters')) {
            return;
        }

        Schema::create('dead_letters', function (Blueprint $table): void {
            $table->id();

            // Original event identifier (UUID/ULID/hex string)
            $table->string('event_id', 64);

            // نام event
            $table->string('event_name');

            // payload کامل event
            $table->longText('payload');

            // علت خطا
            $table->text('error_message')->nullable();

            // stack trace برای debug
            $table->longText('stack_trace')->nullable();

            // زمان fail
            $table->timestamp('failed_at');

            // timestamps لاراول
            $table->timestamps();

            // indexes
            $table->index('event_id');
            $table->index('failed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dead_letters');
    }
};
