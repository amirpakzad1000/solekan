<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\Services;

/**
 * @deprecated SEO handling is now managed by the SEO module via Integration Events
 *             (HandleServiceCreatedSeo, HandleServiceUpdatedSeo, HandleServiceDeletedSeo).
 *             This interface is no longer needed.
 */
interface SeoServiceInterface
{
    /**
     * @deprecated Use the SEO module's event-driven listeners instead.
     */
    public function handleSeo(string $serviceId, array $seoData): void;
}

