<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Listeners;

use Studiobarg\Seo\Domain\Events\{SeoCreated, SeoDeleted, SeoUpdated};
use Studiobarg\Seo\Infrastructure\Services\SeoCacheNamespace;

final class InvalidateSeoCacheListener
{
    public function handleSeoCreated(SeoCreated $event): void { SeoCacheNamespace::invalidate(); }
    public function handleSeoUpdated(SeoUpdated $event): void { SeoCacheNamespace::invalidate(); }
    public function handleSeoDeleted(SeoDeleted $event): void { SeoCacheNamespace::invalidate(); }
}
