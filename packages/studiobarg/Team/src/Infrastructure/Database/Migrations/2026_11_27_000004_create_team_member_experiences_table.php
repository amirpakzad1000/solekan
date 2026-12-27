<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('team_member_experiences')) {
            return;
        }

        Schema::create('team_member_experiences', function (Blueprint $table): void {
            $table->string('id', 64)->primary();
            $table->string('team_member_id', 64);
            $table->string('company_fa', 191);
            $table->string('company_en', 191);
            $table->string('role_fa', 191);
            $table->string('role_en', 191);
            $table->string('period_label', 100)->nullable();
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
        Schema::dropIfExists('team_member_experiences');
    }
};
