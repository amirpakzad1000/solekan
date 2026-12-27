<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\DTOs;

final readonly class SeoActionCandidate
{
    public function __construct(
        public string $scope,
        public string $kind,
        public string $target,
        public string $label,
        public ?string $url,
        public int $priority,
        public array $evidence,
    ) {}

    public function fingerprint(): string
    {
        return hash('sha256', json_encode([$this->kind, $this->target], JSON_THROW_ON_ERROR));
    }
}
