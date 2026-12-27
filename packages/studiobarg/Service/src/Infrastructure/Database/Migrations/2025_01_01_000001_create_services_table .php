<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Studiobarg\Service\Domain\ValueObjects\ServiceStatus;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Migration: Create Services Table
        Schema::create('services', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('icon')->nullable();
            $table->enum('status',[ServiceStatus::PUBLISHED->value, ServiceStatus::DRAFT->value, ServiceStatus::ARCHIVED->value])->nullable();
            $table->uuid('category_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

// Migration: Create Service Translations Table
        Schema::create('service_translations', function (Blueprint $table) {
            $table->id();

            // کلید خارجی از نوع UUID
            $table->foreignUuid('service_id')
                ->constrained('services')
                ->cascadeOnDelete();

            $table->string('locale', 10)->index();

            // فیلدهای ترجمه‌پذیر دقیقاً مطابق StoreServiceRequest
            $table->string('title');
            $table->string('slug')->nullable(); // اگر اسلاگ دارید
            $table->string('short_description')->nullable();
            $table->text('description');
            // جلوگیری از ایجاد دو ترجمه تکراری برای یک زبان
            $table->unique(['service_id', 'locale']);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_translations');
        Schema::dropIfExists('services');
    }
};
