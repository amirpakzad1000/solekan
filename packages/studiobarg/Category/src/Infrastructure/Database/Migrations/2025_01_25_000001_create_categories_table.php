<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('categories')) {
            return;
        }

        Schema::create('categories', function (Blueprint $table): void {
            $table->string('id', 64)->primary();

            $table->string('parent_id', 64)->nullable();
            $table->foreign('parent_id')
                ->references('id')
                ->on('categories')
                ->restrictOnDelete();

            $table->boolean('is_active')->default(true);
            $table->string('type', 64);

            $table->timestamps();

            $table->index('parent_id');
            $table->index('type');
            $table->index('is_active');
            $table->index(['type', 'is_active']);
            $table->index(
                ['type', 'is_active', 'parent_id'],
                'categories_type_active_parent_index'
            );
            $table->index(
                ['parent_id', 'is_active'],
                'categories_parent_active_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
