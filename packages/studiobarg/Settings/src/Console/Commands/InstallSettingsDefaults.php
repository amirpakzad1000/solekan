<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Console\Commands;

use Illuminate\Console\Command;
use Studiobarg\Settings\Infrastructure\Database\Seeders\SettingsSeeder;

final class InstallSettingsDefaults extends Command
{
    protected $signature = 'settings:install-defaults';

    protected $description = 'Install missing configured settings without overwriting existing values';

    public function handle(SettingsSeeder $seeder): int
    {
        $seeder->run();
        $this->info('Missing configured settings installed.');

        return self::SUCCESS;
    }
}
