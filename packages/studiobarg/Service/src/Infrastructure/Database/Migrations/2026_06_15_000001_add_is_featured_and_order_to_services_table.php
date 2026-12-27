<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            if (!Schema::hasColumn('services', 'is_featured')) {
                $table->boolean('is_featured')->default(false)->after('status');
            }
            if (!Schema::hasColumn('services', 'order')) {
                $table->integer('order')->default(0)->after('is_featured');
            }
            if (!Schema::hasColumn('services', 'published_at')) {
                $table->timestamp('published_at')->nullable()->after('order');
            }
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            if (Schema::hasColumn('services', 'published_at')) {
                $table->dropColumn('published_at');
            }
            if (Schema::hasColumn('services', 'order')) {
                $table->dropColumn('order');
            }
            if (Schema::hasColumn('services', 'is_featured')) {
                $table->dropColumn('is_featured');
            }
        });
    }
};

