<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('team_member_skills')) {
            return;
        }

        Schema::create('team_member_skills', function (Blueprint $table): void {
            $table->string('id', 64)->primary();
            $table->string('team_member_id', 64);
            $table->string('title_fa', 191);
            $table->string('title_en', 191);
            $table->unsignedTinyInteger('percentage')->default(0);
            $table->integer('sort_order')->default(0)->index();
            $table->timestamps();

            $table->foreign('team_member_id')
                ->references('id')
                ->on('team_members')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_member_skills');
    }
};
