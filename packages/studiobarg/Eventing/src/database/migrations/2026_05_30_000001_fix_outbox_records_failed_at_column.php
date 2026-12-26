<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('outbox_records') || ! Schema::hasColumn('outbox_records', 'failed_at')) {
            return;
        }

        Schema::table('outbox_records', function (Blueprint $table): void {
            $table->dateTime('failed_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('outbox_records') || ! Schema::hasColumn('outbox_records', 'failed_at')) {
            return;
        }

        Schema::table('outbox_records', function (Blueprint $table): void {
            $table->longText('failed_at')->nullable()->change();
        });
    }
};
