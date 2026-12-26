<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_meta', function (Blueprint $table) {
            // ۱. کلید اصلی
            $table->uuid('id')->primary();

            // ۲. ستون‌های پلی‌مورفیک (یکپارچه شده با پشتیبانی از integer، ULID و UUID)
            $table->string('model_type', 100);
            $table->string('model_id', 64);

            // ۳. زبان و کانتکست
            $table->string('locale', 10)->default('fa');
            $table->string('context');
            $table->string('slug');

            // ۴. دیتای اصلی سئو
            $table->string('meta_title', 60)->nullable();
            $table->string('meta_description', 160)->nullable();
            $table->json('meta_keywords')->nullable();

            // ۵. دیتای پیشرفته سئو
            $table->string('canonical')->nullable();
            $table->string('robots', 50)->default('index,follow');
            $table->json('hreflang')->nullable();
            $table->json('og')->nullable();
            $table->json('twitter')->nullable();

            // ۶. اسکیما و دیتای ساختاریافته
            $table->string('schema_type')->nullable();
            $table->json('structured_data')->nullable();

            // ۷. سایت‌مپ و وضعیت
            $table->decimal('sitemap_priority', 2, 1)->default(0.5);
            $table->string('sitemap_changefreq', 20)->default('weekly');
            $table->boolean('is_active')->default(true);

            // ۸. Timestamp
            $table->timestamps();

            // ----------------------------------------------------------------
            // ۹. ایندکس‌ها و محدودیت‌ها (بهینه شده)
            // ----------------------------------------------------------------

            // جلوگیری از ثبت دو سئو برای یک مدل در یک زبان یکسان
            $table->unique(['model_type', 'model_id', 'locale'], 'seo_meta_model_locale_unique');

            // (مهم برای چندزبانه): اسلاگ باید در یک کانتکست و یک زبان خاص یکتا باشد
            $table->unique(['context', 'slug', 'locale'], 'seo_meta_context_slug_locale_unique');

            // ایندکس ترکیبی برای سریع‌ترین جستجوی رکورد فعال (مثلاً در Router)
            $table->index(['context', 'slug', 'is_active'], 'seo_meta_router_index');

            // ایندکس ترکیبی برای تولید سریع سایت‌مپ
            $table->index(['context', 'is_active', 'sitemap_priority'], 'seo_meta_sitemap_index');
        });

        Schema::create('slug_history', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('seo_meta_id')->constrained('seo_meta')->cascadeOnDelete();
            $table->string('old_slug');
            $table->string('new_slug');
            $table->timestamp('created_at')->useCurrent(); // فقط زمان ایجاد نیاز است

            $table->index(['old_slug', 'seo_meta_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slug_history');
        Schema::dropIfExists('seo_meta');
    }
};
