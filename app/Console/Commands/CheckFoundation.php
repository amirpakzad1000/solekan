<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\IdentitySchema;
use Illuminate\Console\Command;
use Throwable;

final class CheckFoundation extends Command
{
    protected $signature = 'solekan:check';
    protected $description = 'Check package identity configuration and existing database without changing data';

    public function handle(): int
    {
        try {
            IdentitySchema::assertCompatible();
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Identity configuration and existing schema are compatible.');

        return self::SUCCESS;
    }
}
