<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\DTOs;

/** An eligible localized target. Null paths mean its body was not inspected. */
final readonly class ContextualLinkPage
{
    /** @param list<string>|null $paths */
    public function __construct(
        public string $id,
        public string $context,
        public string $locale,
        public string $title,
        public string $url,
        public string $path,
        public ?array $paths,
        public string $text = '',
        public bool $titleTextLimited = false,
    ) {}

    public function key(): string
    {
        return $this->context . ':' . $this->id . ':' . $this->locale;
    }
}
