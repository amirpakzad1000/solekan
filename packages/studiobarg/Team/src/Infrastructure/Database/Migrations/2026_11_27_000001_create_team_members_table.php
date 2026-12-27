<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('team_members')) {
            return;
        }

        Schema::create('team_members', function (Blueprint $table): void {
            $table->string('id', 64)->primary();
            $table->string('user_id', 64)->nullable()->index();
            $table->string('department', 64)->nullable()->index();
            $table->unsignedTinyInteger('experience_years')->default(0);
            $table->string('email', 191)->nullable();
            $table->string('phone', 50)->nullable();
            $table->json('social_links')->nullable();
            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->integer('sort_order')->default(0)->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_members');
    }
};
