<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Services;

use Studiobarg\Seo\Application\Contracts\ServiceSeoDataProviderInterface;
use Studiobarg\Seo\Application\Contracts\ServiceSeoUrlResolverInterface;
use Studiobarg\Seo\Application\DTOs\BreadcrumbData;
use Studiobarg\Seo\Application\DTOs\ServiceInternalLinkData;
use Studiobarg\Seo\Application\DTOs\ServiceSchemaData;
use Studiobarg\Seo\Application\DTOs\ServiceSeoSignals;
use Studiobarg\Seo\Infrastructure\Queries\ServiceSeoQuery;

/**
 * Provides SEO-relevant signals from the Service module.
 *
 * Schema reality:
 *   services             — id, icon, status, category_id
 *   service_translations — service_id, locale, title, slug, short_description, description
 */
final class LaravelServiceSeoDataProvider implements ServiceSeoDataProviderInterface
{
    public function __construct(
        private readonly ServiceSeoQuery               $query,
        private readonly ServiceSeoUrlResolverInterface $urlResolver,
    ) {}

    public function getServiceSeoSignals(string $seoableId): ?ServiceSeoSignals
    {
        $service = $this->query->findForSeoSignals($seoableId);

        if ($service === null) {
            return null;
        }

        $photosCount = $this->query->countMediaImages($seoableId);

        // Measure description length from available text fields.
        $descriptionLength = 0;
        foreach (['description', 'short_description'] as $field) {
            $value = isset($service->{$field}) ? (string) $service->{$field} : '';
            $normalized = trim(strip_tags($value));
            if ($normalized !== '' && mb_strlen($normalized) > $descriptionLength) {
                $descriptionLength = mb_strlen($normalized);
            }
        }

        $statusValue = $service->status ?? 'published';
        $isActive    = in_array($statusValue, ['published', 'active'], true);

        return new ServiceSeoSignals(
            serviceId:           $service->id,
            slug:                $service->slug ?? '',
            isActive:            $isActive,
            photosCount:         $photosCount,
            descriptionLength:   $descriptionLength,
            hasPrice:            false,   // services table has no price column
            status:              $statusValue,
            availabilityStatus:  null,
            expireAt:            null,
        );
    }

    public function getServiceSchemaData(string $seoableId): ?ServiceSchemaData
    {
        $service = $this->query->findForSchemaData($seoableId);

        if ($service === null) {
            return null;
        }

        $images      = $this->query->getMediaImages($seoableId, 10);
        $isAvailable = ($service->status ?? '') === 'published';

        return new ServiceSchemaData(
            serviceId:   $service->id,
            slug:        $service->slug    ?? '',
            name:        $service->title   ?? 'Service',
            description: $service->description ?? '',
            images:      $images,
            price:       null,
            isAvailable: $isAvailable,
            geo:         null,
        );
    }

    public function getServiceBreadcrumbData(string $seoableId): ?BreadcrumbData
    {
        $service = $this->query->findForBreadcrumbData($seoableId);

        if ($service === null) {
            return null;
        }

        return new BreadcrumbData(
            currentPageName: $service->title  ?? '',
            currentPageUrl:  $this->urlResolver->resolveUrl($service->slug ?? ''),
        );
    }

    public function getServiceInternalLinkData(string $seoableId): ?ServiceInternalLinkData
    {
        $service = $this->query->findForInternalLinkData($seoableId);

        if ($service === null) {
            return null;
        }

        $baseUrl = rtrim((string) config('app.url'), '/');
        $locale  = app()->getLocale() ?: 'fa';

        $listingRoot = [
            'title' => 'Services',
            'url'   => $baseUrl . '/' . $locale . '/services',
        ];

        $similarServicesData = $this->query->findSimilarProperties(
            serviceId:       $service->id,
            categoryId:      $service->category_id ?? null,
            transactionType: null,
            price:           null,
            limit:           6,
        );

        $similarServices = array_map(fn ($row) => [
            'id'    => $row['id'],
            'slug'  => $row['slug'] ?? '',
            'title' => $row['title'] ?? '',
        ], $similarServicesData);

        return new ServiceInternalLinkData(
            portfolio:       null,
            listingRoot:     $listingRoot,
            similarService:  $similarServices,
        );
    }

    /** @deprecated */
    public function getSer(string $seoableId): ?ServiceSeoSignals
    {
        return null;
    }
}
