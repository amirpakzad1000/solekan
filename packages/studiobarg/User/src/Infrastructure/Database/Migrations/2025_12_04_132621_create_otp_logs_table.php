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
        $otpLogsTable = (string) config('user.table_names.otp_logs', 'otp_logs');

        Schema::create($otpLogsTable, function (Blueprint $table) use ($usersTable) {
            $table->string('id', 64)->primary();

            $table->string('user_id', 64)->nullable()->index();
            $table->foreign('user_id')
                ->references('id')
                ->on($usersTable)
                ->cascadeOnDelete();

            $table->string('identifier', 255);
            $table->string('mobile', 255)->nullable();
            $table->string('otp_code', 255);
            $table->enum('type', ['login', 'register', 'reset_password'])->default('login');
            $table->enum('status', ['sent', 'verified', 'expired', 'failed'])->default('sent');
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['identifier', 'type'], 'otp_logs_identifier_type_index');
            $table->index('status');
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists((string) config('user.table_names.otp_logs', 'otp_logs'));
    }
};
