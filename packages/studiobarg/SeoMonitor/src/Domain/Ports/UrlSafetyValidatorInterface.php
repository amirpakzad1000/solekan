<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Domain\Ports;

interface UrlSafetyValidatorInterface
{
    public function isSafeUrl(string $url): bool;

    public function assertSafeUrl(string $url): void;
}
