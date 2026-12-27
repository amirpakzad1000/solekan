<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notification_messages')) {
            return;
        }

        if (! Schema::hasColumn('notification_messages', 'tracking_code')) {
            Schema::table('notification_messages', function (Blueprint $table) {
                $table->string('tracking_code', 32)->nullable()->unique()->after('id');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('notification_messages')) {
            return;
        }

        if (Schema::hasColumn('notification_messages', 'tracking_code')) {
            Schema::table('notification_messages', function (Blueprint $table) {
                if (\Illuminate\Support\Facades\DB::getDriverName() !== 'sqlite') {
                    $table->dropUnique(['tracking_code']);
                }
                $table->dropColumn('tracking_code');
            });
        }
    }
};
