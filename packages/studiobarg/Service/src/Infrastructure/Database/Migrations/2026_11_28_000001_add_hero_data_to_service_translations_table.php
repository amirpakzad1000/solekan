<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('service_translations') && !Schema::hasColumn('service_translations', 'hero_data')) {
            Schema::table('service_translations', function (Blueprint $table) {
                $table->json('hero_data')->nullable()->after('description');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('service_translations') && Schema::hasColumn('service_translations', 'hero_data')) {
            Schema::table('service_translations', function (Blueprint $table) {
                $table->dropColumn('hero_data');
            });
        }
    }
};
