<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Contracts;

interface IdGeneratorInterface
{
    public function generate(): string;
}
