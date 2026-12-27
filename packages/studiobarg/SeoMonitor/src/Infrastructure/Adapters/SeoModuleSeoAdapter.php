<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Infrastructure\Adapters;

use Illuminate\Support\Facades\Log;
use Studiobarg\Seo\Application\Contracts\ContentSeoStateProviderInterface;
use Studiobarg\Seo\Infrastructure\Services\SitemapContextRegistry;
use Studiobarg\Seo\Application\Services\SeoReadModelBuilder;
use Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface;
use Studiobarg\SeoMonitor\Application\DTOs\AuditableSeoRecord;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSeoPortInterface;

final class SeoModuleSeoAdapter implements SeoMonitorSeoPortInterface
{
    public function __construct(
        private readonly SeoRepositoryInterface $seoRepository,
        private readonly SeoReadModelBuilder $readModelBuilder,
        private readonly ?SitemapContextRegistry $registry = null,
    ) {
    }

    public function findForAudit(string $context, int $sampleSize = -1): array
    {
        $provider = $this->registry?->getResolver($context);
        if ($provider instanceof ContentSeoStateProviderInterface) {
            $records = [];
            $storedMeta = [];
            foreach ($this->seoRepository->findAllForSitemap($context, false) as $meta) {
                $storedMeta[$meta->seoableId() . ':' . $meta->locale()] = $meta;
            }
            foreach ($provider->states(publicOnly: false, includeSchema: true) as $state) {
                if ($sampleSize >= 0 && count($records) >= $sampleSize) {
                    break;
                }
                $meta = $storedMeta[$state->modelId . ':' . $state->locale] ?? null;
                $links = null;
                if ($meta !== null) {
                    try {
                        $links = $this->readModelBuilder->build($meta)->internalLinks;
                    } catch (\InvalidArgumentException $exception) {
                        Log::warning('[SEO Monitor] Malformed article metadata.', ['id' => $meta->id()]);
                    }
                }
                $records[] = new AuditableSeoRecord(
                    slug: $state->selfUrl ? (string) parse_url($state->selfUrl, PHP_URL_PATH) : $state->slug,
                    context: $context, canonical: $state->canonicalUrl,
                    shouldIndex: $state->shouldIndex(), shouldIncludeInSitemap: $state->shouldIncludeInSitemap(),
                    jsonLd: $state->schema, internalLinks: $links, seoableType: $meta?->seoableType(), seoableId: $state->modelId,
                    expectedCanonical: $state->selfUrl, schemaExpected: $state->shouldIncludeInSitemap(),
                );
            }
            return $records;
        }

        $seoMetas = $this->seoRepository->findAllForSitemap($context, false);

        if ($sampleSize >= 0 && count($seoMetas) > $sampleSize) {
            $seoMetas = array_slice($seoMetas, 0, $sampleSize);
        }

        $records = [];

        foreach ($seoMetas as $seoMeta) {
            try {
                $readModel = $this->readModelBuilder->build($seoMeta);
            } catch (\InvalidArgumentException $e) {
                Log::warning('[SEO Monitor] Skipping malformed SeoMeta record during audit.', [
                    'seo_meta_id' => $seoMeta->id(),
                    'context' => $context,
                    'slug' => $seoMeta->slug(),
                    'error' => $e->getMessage(),
                ]);

                continue;
            }

            $records[] = new AuditableSeoRecord(
                slug: $readModel->slug,
                context: $context,
                canonical: $readModel->canonical,
                shouldIndex: $readModel->shouldIndex,
                shouldIncludeInSitemap: $readModel->shouldIncludeInSitemap,
                jsonLd: $readModel->jsonLd,
                internalLinks: $readModel->internalLinks,
                seoableType: $seoMeta->seoableType(),
                seoableId: $seoMeta->seoableId(),
            );
        }

        return $records;
    }
}
