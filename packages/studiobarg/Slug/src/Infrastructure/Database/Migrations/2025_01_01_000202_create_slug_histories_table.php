<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('slug_histories')) {
            return;
        }

        Schema::create('slug_histories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('slug_id')->constrained('slugs')->cascadeOnDelete();
            $table->string('old_slug', 500)->nullable()->index();
            $table->string('new_slug', 500)->nullable();
            $table->string('old_path', 500)->nullable()->index();
            $table->string('new_path', 500)->nullable();
            $table->string('model_type')->nullable();
            $table->string('model_id', 64)->nullable();
            $table->string('locale', 10)->default('fa');
            $table->timestamps();

            $table->index(['model_type', 'model_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slug_histories');
    }
};
