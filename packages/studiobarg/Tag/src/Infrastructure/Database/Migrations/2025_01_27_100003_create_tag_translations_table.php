<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tag_translations')) {
            return;
        }

        Schema::create('tag_translations', function (Blueprint $table) {
            $table->uuid('id')->primary(); // شناسه یکتای ترجمه

            // اتصال اصولی UUID به جدول tags
            $table->foreignUuid('tag_id')->constrained('tags')->cascadeOnDelete();

            $table->string('locale', 10)->index();
            $table->string('name', 191);
            $table->text('description')->nullable();

            // اطلاعات سئو (اختیاری)
            $table->string('seo_title', 191)->nullable();
            $table->string('seo_description', 500)->nullable();

            // متادیتاهای ترجمه
            $table->string('translation_status', 20)->nullable()->default('ready');
            $table->string('translation_provider', 50)->nullable()->default('manual');

            $table->timestamps();

            // جلوگیری از ثبت دو ترجمه تکراری برای یک زبان در یک تگ
            $table->unique(['tag_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tag_translations');
    }
};