<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            // --- Identity ---
            $table->uuid('id')->primary();

            // --- Relations ---
            $table->uuid('author_id')->nullable();
            $table->foreign('author_id')->references('id')->on('users')->nullOnDelete();

            $table->string('category_id', 64)->nullable();
            $table->foreign('category_id')->references('id')->on('categories')->nullOnDelete();

            // --- Workflow ---
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamp('scheduled_at')->nullable()->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->unsignedSmallInteger('priority')->default(0);

            // --- Stats ---
            $table->unsignedBigInteger('views')->default(0);
            $table->unsignedSmallInteger('reading_time')->default(0);

            // --- Approval workflow ---
            $table->uuid('updated_by')->nullable();
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();

            $table->uuid('approved_by')->nullable();
            $table->foreign('approved_by')->references('id')->on('users')->nullOnDelete();

            $table->timestamp('approved_at')->nullable();

            // --- Internal ---
            $table->text('internal_note')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // --- Indexes ---
            $table->index(['status', 'published_at']);
            $table->index(['author_id', 'status']);
            $table->index(['is_featured', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
