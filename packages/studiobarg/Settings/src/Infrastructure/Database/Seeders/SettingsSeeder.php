<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Studiobarg\Settings\Infrastructure\Persistence\Models\SettingModel;

final class SettingsSeeder extends Seeder
{
    /** Compatibility entry point for the historical data migration. */
    public static function serviceGrowDefaults(): array
    {
        return (array) config('settings.legacy_service_defaults', []);
    }

    public function run(): void
    {
        foreach (array_merge((array) config('settings.definitions', []), self::serviceGrowDefaults()) as $definition) {
            SettingModel::firstOrCreate(['key' => $definition['key']], $definition);
        }
    }
}
