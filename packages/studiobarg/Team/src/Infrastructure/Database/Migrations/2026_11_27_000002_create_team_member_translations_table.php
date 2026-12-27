<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('team_member_translations')) {
            return;
        }

        Schema::create('team_member_translations', function (Blueprint $table): void {
            $table->string('id', 64)->primary();
            $table->string('team_member_id', 64);
            $table->string('locale', 10)->index();
            $table->string('name', 191);
            $table->string('position', 191);
            $table->string('department_label', 191)->nullable();
            $table->text('short_bio')->nullable();
            $table->string('bio_title', 255)->nullable();
            $table->longText('biography')->nullable();
            $table->string('skills_heading', 255)->nullable();
            $table->text('skills_summary')->nullable();
            $table->timestamps();

            $table->unique(['team_member_id', 'locale']);
            $table->foreign('team_member_id')
                ->references('id')
                ->on('team_members')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_member_translations');
    }
};
