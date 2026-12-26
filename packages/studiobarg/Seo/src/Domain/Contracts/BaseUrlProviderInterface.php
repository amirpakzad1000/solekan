<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Domain\Contracts;

interface BaseUrlProviderInterface
{
    public function getBaseUrl(): string;
}
