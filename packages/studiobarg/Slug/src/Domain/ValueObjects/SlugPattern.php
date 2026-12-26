<?php
// Studiobarg/Slug/Domain/ValueObjects/SlugPattern.php

declare(strict_types=1);

namespace Studiobarg\Slug\Domain\ValueObjects;

use InvalidArgumentException;

final class SlugPattern
{
    private readonly string $pattern;

    // مثال: {locale}/articles/{year}/{month}/{slug}
    public function __construct(string $pattern)
    {
        if (empty(trim($pattern))) {
            throw new InvalidArgumentException('Slug pattern cannot be empty.');
        }

        $this->pattern = $pattern;
    }

    public function resolve(array $variables): SlugValue
    {
        $result = $this->pattern;

        foreach ($variables as $key => $value) {
            $result = str_replace("{{$key}}", $value, $result);
        }

        // چک: آیا variable حل نشده باقی مانده؟
        if (preg_match('/\{[a-zA-Z_]+\}/', $result)) {
            throw new InvalidArgumentException(
                "Unresolved variables in pattern: [{$result}]"
            );
        }

        return new SlugValue($result);
    }

    public function toString(): string
    {
        return $this->pattern;
    }

    public function getVariables(): array
    {
        preg_match_all('/\{([a-zA-Z_]+)\}/', $this->pattern, $matches);
        return $matches[1] ?? [];
    }
}
