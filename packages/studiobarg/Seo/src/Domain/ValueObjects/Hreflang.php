<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Domain\ValueObjects;

final readonly class Hreflang
{
    public function __construct(
        private string $lang,
        private string $url
    ) {
        $this->validate();
    }

    private function validate(): void
    {
        if (empty(trim($this->lang))) {
            throw new \InvalidArgumentException('Hreflang language code cannot be empty');
        }

        if (empty(trim($this->url))) {
            throw new \InvalidArgumentException('Hreflang URL cannot be empty');
        }

        if (!filter_var($this->url, FILTER_VALIDATE_URL)) {
            throw new \InvalidArgumentException('Hreflang URL must be a valid URL');
        }
    }

    public function lang(): string
    {
        return $this->lang;
    }

    public function url(): string
    {
        return $this->url;
    }

    public function toArray(): array
    {
        return [
            'lang' => $this->lang,
            'url' => $this->url,
        ];
    }
}

