<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Domain\Contracts;

interface TransliteratorInterface
{
    public function transliterate(string $text): string;
}
