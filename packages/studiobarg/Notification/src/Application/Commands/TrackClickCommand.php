<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Commands;

final class TrackClickCommand
{
    public function __construct(
        public readonly string $trackingCode,
        public readonly ?string $encodedTarget,
        public readonly ?string $ipAddress,
        public readonly ?string $userAgent,
    ) {}
}
