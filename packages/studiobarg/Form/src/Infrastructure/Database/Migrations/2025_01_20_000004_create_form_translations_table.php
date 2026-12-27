<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('form_translations', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('form_id', 64)->index();
            $table->foreign('form_id')->references('id')->on('forms')->restrictOnDelete();
            $table->string('locale', 5)->index();
            $table->string('name');
            $table->json('settings')->nullable();
            $table->timestamps();

            $table->unique(['form_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_translations');
    }
};
