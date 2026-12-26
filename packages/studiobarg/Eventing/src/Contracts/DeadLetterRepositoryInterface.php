<?php

declare(strict_types=1);

namespace Eventing\Contracts;

interface DeadLetterRepositoryInterface
{
    public function store(
        string  $eventName,
        string  $payload,
        string  $errorMessage,
        ?string $stackTrace = null,
    ): void;
}
