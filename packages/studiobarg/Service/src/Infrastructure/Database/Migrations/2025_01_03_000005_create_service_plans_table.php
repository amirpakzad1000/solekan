<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additive: article revisions (snapshots + created_by + change_summary).
     */
    public function up(): void
    {
        // Migration: Create Service Plans Table
        Schema::create('service_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('service_id')->constrained('services')->cascadeOnDelete();
            $table->decimal('price', 15, 2)->default(0);
            $table->decimal('discounted_price', 15, 2)->nullable();
            $table->string('billing_cycle')->default('monthly'); // monthly, yearly, one_time, project
            $table->boolean('is_contact_for_price')->default(false);
            $table->boolean('is_recommended')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('order')->default(0); // برای حفظ ترتیب پلن‌ها
            $table->timestamps();
        });

// جدول ترجمه پلن‌ها (شامل ویژگی‌های داینامیک JSON)
        Schema::create('service_plan_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_plan_id')->constrained('service_plans')->cascadeOnDelete();
            $table->string('locale')->index();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('button_text')->nullable();

            // ستون حیاتی برای ذخیره ویژگی‌های داینامیک (مثل: مدت پشتیبانی، نوع سرور و...)
            $table->json('features')->nullable();

            $table->unique(['service_plan_id', 'locale']);
        });


    }

    public function down(): void
    {
        Schema::dropIfExists('service_plan_translations');
        Schema::dropIfExists('service_plans');
    }
};
