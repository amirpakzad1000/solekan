<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Exceptions;

use Exception;

final class TemplateNotFoundException extends Exception
{
    public static function byCode(string $code): self
    {
        return new self("Notification template [{$code}] was not found or is inactive.");
    }
}
