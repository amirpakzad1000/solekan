<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\Contracts;

interface ServiceSeoUrlResolverInterface
{
    public function resolveUrl(string $Slug);
}
