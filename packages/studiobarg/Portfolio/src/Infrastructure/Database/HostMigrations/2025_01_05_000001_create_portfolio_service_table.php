<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('portfolio_service', function (Blueprint $table) {
            $table->foreignUuid('portfolio_id')
                ->constrained('portfolios')
                ->cascadeOnDelete();
            $table->foreignUuid('service_id')
                ->constrained('services')
                ->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['portfolio_id', 'service_id']);
            $table->index('portfolio_id');
            $table->index('service_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolio_service');
    }
};

