<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        if (! Schema::hasColumn('settings', 'updated_by')) {
            Schema::table('settings', function (Blueprint $table): void {
                $table->string('updated_by', 64)->nullable()->index()->after('payload');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('settings') && Schema::hasColumn('settings', 'updated_by')) {
            Schema::table('settings', function (Blueprint $table): void {
                $table->dropColumn('updated_by');
            });
        }
    }
};
