<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('slugs')) {
            return;
        }

        Schema::create('slugs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('model_type', 100)->index();
            $table->string('model_id', 64)->index();
            $table->string('slug', 500);
            $table->string('locale', 10);
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->unique(['model_type', 'model_id', 'locale']);
            $table->index(['slug', 'locale', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slugs');
    }
};
