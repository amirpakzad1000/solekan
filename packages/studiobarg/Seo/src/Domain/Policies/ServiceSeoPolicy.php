<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Domain\Policies;

use Studiobarg\Seo\Application\DTOs\ServiceSeoSignals;

final class ServiceSeoPolicy
{
    private const MIN_PHOTOS = 0;
    private const MIN_DESCRIPTION_LENGTH = 100;

    public function shouldIndex(ServiceSeoSignals $signals): bool
    {
        if ($signals->isInactive()) {
            return false;
        }

        if (!$signals->isActive) {
            return false;
        }

        if ($signals->photosCount < self::MIN_PHOTOS) {
            return false;
        }

        if ($signals->descriptionLength < self::MIN_DESCRIPTION_LENGTH) {
            return false;
        }

        return true;
    }

    public function resolveRobots(ServiceSeoSignals $signals): string
    {
        if (!$this->shouldIndex($signals)) {
            return 'noindex,follow';
        }

        return 'index,follow';
    }

    public function shouldIncludeInSitemap(ServiceSeoSignals $signals): bool
    {
        return $this->shouldIndex($signals);
    }

    public function resolveCanonical(ServiceSeoSignals $signals, ?string $currentCanonical, ?string $fallbackUrl = null): ?string
    {
        if (!$this->shouldIndex($signals)) {
            return $fallbackUrl;
        }

        return $currentCanonical;
    }

    public function determineSitemapPriority(ServiceSeoSignals $signals, float $basePriority): float
    {
        if (!$this->shouldIndex($signals)) {
            return 0.0;
        }

        $priority = $basePriority;

        if ($signals->photosCount >= 12) {
            $priority += 0.1;
        }

        if ($signals->descriptionLength >= 500) {
            $priority += 0.1;
        }

        return min(1.0, $priority);
    }

    public function determineSitemapChangefreq(ServiceSeoSignals $signals): string
    {
        if (!$this->shouldIndex($signals)) {
            return 'monthly';
        }

        return 'weekly';
    }
}
