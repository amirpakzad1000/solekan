<?php

declare(strict_types=1);

namespace Studiobarg\Media\Domain\Exceptions;

final class MediaNotFoundException extends \RuntimeException
{
    public static function withId(string $id): self
    {
        return new self("Media record not found: {$id}");
    }
}
