<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('form_field_translations', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('form_field_id', 64)->index();
            $table->foreign('form_field_id')->references('id')->on('form_fields')->cascadeOnDelete();
            $table->string('locale', 5)->index();
            $table->string('label');
            $table->text('placeholder')->nullable();
            $table->text('help_text')->nullable();
            $table->json('options')->nullable();
            $table->timestamps();

            $table->unique(['form_field_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_field_translations');
    }
};
