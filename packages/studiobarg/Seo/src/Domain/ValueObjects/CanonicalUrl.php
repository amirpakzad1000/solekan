<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Domain\ValueObjects;

final readonly class CanonicalUrl
{
    public function __construct(
        private string $value
    ) {
        $this->validate();
    }

    private function validate(): void
    {
        $trimmed = trim($this->value);
        if ($trimmed === '') {
            throw new \InvalidArgumentException('Canonical URL cannot be empty');
        }

        if (!filter_var($trimmed, FILTER_VALIDATE_URL)) {
            throw new \InvalidArgumentException('Canonical URL must be a valid URL');
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new \InvalidArgumentException('Canonical URL must use http or https scheme');
        }
    }

    public function value(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
