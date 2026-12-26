<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Services;

use Illuminate\Support\Str;
use Studiobarg\User\Application\Contracts\IdGeneratorInterface;

final class UlidGenerator implements IdGeneratorInterface
{
    public function generate(): string
    {
        return (string) Str::ulid();
    }
}
