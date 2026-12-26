<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('media')) {
            return;
        }

        $userModel = config('auth.providers.users.model');
        $types = array_values(array_filter(array_unique([
            is_string($userModel) ? $userModel : null,
            'user',
        ])));

        if ($types === []) {
            return;
        }

        DB::table('media')
            ->whereIn('model_type', $types)
            ->where('collection_name', 'profile')
            ->update(['collection_name' => 'avatar']);
    }

    public function down(): void
    {
        if (!Schema::hasTable('media')) {
            return;
        }

        $userModel = config('auth.providers.users.model');
        $types = array_values(array_filter(array_unique([
            is_string($userModel) ? $userModel : null,
            'user',
        ])));

        if ($types === []) {
            return;
        }

        DB::table('media')
            ->whereIn('model_type', $types)
            ->where('collection_name', 'avatar')
            ->update(['collection_name' => 'profile']);
    }
};
