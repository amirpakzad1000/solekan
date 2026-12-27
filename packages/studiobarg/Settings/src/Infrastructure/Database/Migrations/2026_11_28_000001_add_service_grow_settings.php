<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Studiobarg\Settings\Infrastructure\Database\Seeders\SettingsSeeder;
use Studiobarg\Settings\Infrastructure\Persistence\Models\SettingModel;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        foreach (SettingsSeeder::serviceGrowDefaults() as $item) {
            SettingModel::firstOrCreate(
                ['key' => $item['key']],
                [
                    'group'           => $item['group'],
                    'type'            => $item['type'],
                    'is_translatable' => $item['is_translatable'],
                    'payload'         => $item['payload'],
                ]
            );
        }
    }

    public function down(): void
    {
        // Data migration: never delete settings that may have since been edited.
    }
};
