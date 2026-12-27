<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('form_fields', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('form_id', 64)->nullable()->index();
            $table->foreign('form_id')->references('id')->on('forms')->restrictOnDelete();
            $table->string('name');
            $table->string('type');
            $table->string('label');
            $table->text('validation')->nullable();
            $table->json('options')->nullable();
            $table->text('placeholder')->nullable();
            $table->text('help_text')->nullable();
            $table->boolean('is_required')->default(false);
            $table->integer('order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_fields');
    }
};
