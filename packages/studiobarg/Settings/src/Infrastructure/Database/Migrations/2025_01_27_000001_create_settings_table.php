<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table): void {
            $table->string('id', 64)->primary();
            $table->string('group', 50)->index();
            $table->string('key')->unique();
            $table->string('type', 20);
            $table->boolean('is_translatable')->default(false);
            $table->json('payload')->nullable();
            $table->string('updated_by', 64)->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
