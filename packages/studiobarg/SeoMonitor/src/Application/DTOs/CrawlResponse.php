<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\DTOs;

final readonly class CrawlResponse
{
    /** @param array<string,list<string>> $headers Lowercase names, selected response headers only. */
    public function __construct(
        public ?int $status,
        public array $headers = [],
        public string $body = '',
        public ?string $error = null,
    ) {}

    public function values(string $name): array
    {
        return $this->headers[strtolower($name)] ?? [];
    }

    public function isHtml(): bool
    {
        $type = strtolower(trim(explode(';', $this->values('content-type')[0] ?? '')[0]));
        return in_array($type, ['text/html', 'application/xhtml+xml'], true);
    }
}
