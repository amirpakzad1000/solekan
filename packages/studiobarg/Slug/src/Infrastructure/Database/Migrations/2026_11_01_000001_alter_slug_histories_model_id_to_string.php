<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tags (and other UUID entities) store model_id as string in `slugs`,
 * but slug_histories.model_id was unsignedBigInteger — breaking TagUpdated history inserts.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('slug_histories')) {
            return;
        }

        Schema::table('slug_histories', function (Blueprint $table) {
            $table->string('model_id', 191)->nullable()->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('slug_histories')) {
            return;
        }

        Schema::table('slug_histories', function (Blueprint $table) {
            $table->unsignedBigInteger('model_id')->change();
        });
    }
};
