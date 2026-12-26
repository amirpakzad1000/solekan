<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $usersTable = (string) config('user.table_names.users', 'users');
        $resetTable = (string) config('user.table_names.password_reset_tokens', 'password_reset_tokens');
        $sessionsTable = (string) config('user.table_names.sessions', 'sessions');

        Schema::create($usersTable, function (Blueprint $table) {
            $table->string('id', 64)->primary();

            // Identity Core
            $table->string('name');
            $table->string('username', 50)->nullable()->unique();
            $table->string('email')->unique();
            $table->string('mobile', 20)->nullable()->index();

            // Optional nullable metadata columns (retained for backward compatibility)
            $table->string('ip')->nullable();
            $table->text('bio')->nullable();
            $table->string('headline')->nullable();
            $table->enum('sex', ['male', 'female'])->nullable()->default('male');
            $table->string('website')->nullable();
            $table->string('telegram')->nullable();

            // Authentication & Verification
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('mobile_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();

            // Ephemeral OTP fields
            $table->string('otp_code', 255)->nullable();
            $table->timestamp('otp_expires_at')->nullable();

            // Account Status
            $table->enum('status', ['active', 'inactive', 'ban'])->default('active');

            $table->timestamps();
        });

        Schema::create($resetTable, function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create($sessionsTable, function (Blueprint $table) use ($usersTable) {
            $table->string('id')->primary();
            $table->string('user_id', 64)->nullable()->index();
            $table->foreign('user_id')
                ->references('id')
                ->on($usersTable)
                ->cascadeOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists((string) config('user.table_names.sessions', 'sessions'));
        Schema::dropIfExists((string) config('user.table_names.password_reset_tokens', 'password_reset_tokens'));
        Schema::dropIfExists((string) config('user.table_names.users', 'users'));
    }
};
