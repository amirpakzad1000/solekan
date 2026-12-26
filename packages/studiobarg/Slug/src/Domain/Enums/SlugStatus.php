<?php
// Studiobarg/Slug/Domain/Enums/SlugStatus.php

declare(strict_types=1);

namespace Studiobarg\Slug\Domain\Enums;

enum SlugStatus: string
{
    case Active   = 'active';
    case Inactive = 'inactive';
    case Redirect = 'redirect';
}
