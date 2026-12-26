<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Studiobarg\Seo\Domain\Contracts\BaseUrlProviderInterface;
use Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface;
use Studiobarg\Seo\Domain\Entities\SeoMeta;
use Studiobarg\Seo\Domain\Services\CanonicalResolverService;
use Studiobarg\Seo\Domain\ValueObjects\SeoContextType;

final class CanonicalResolverServiceTest extends TestCase
{
    public function test_resolves_canonical_with_persian_utf8_slug_and_trailing_slash_base_url(): void
    {
        $seoMeta = new SeoMeta(
            id: 'seo-1',
            seoableId: 'art-1',
            seoableType: 'Article',
            context: SeoContextType::fromString('article'),
            slug: 'طراحی-سایت-حرفه‌ای',
            locale: 'fa'
        );

        $repository = $this->createMock(SeoRepositoryInterface::class);
        $repository->method('findBySlugAndContext')
            ->with('طراحی-سایت-حرفه‌ای', 'article')
            ->willReturn($seoMeta);

        $baseUrlProvider = $this->createMock(BaseUrlProviderInterface::class);
        $baseUrlProvider->method('getBaseUrl')->willReturn('https://studiobarg.com/');

        $service = new CanonicalResolverService($repository, $baseUrlProvider);
        $canonical = $service->resolveCanonical('طراحی-سایت-حرفه‌ای', 'article', 'fa');

        $this->assertNotNull($canonical);
        $this->assertSame(
            'https://studiobarg.com/fa/articles/' . rawurlencode('طراحی-سایت-حرفه‌ای'),
            $canonical->value()
        );
    }

    public function test_falls_back_cleanly_when_base_url_provider_returns_empty_or_schemeless_host(): void
    {
        $seoMeta = new SeoMeta(
            id: 'seo-2',
            seoableId: 'team-1',
            seoableType: 'TeamMember',
            context: SeoContextType::fromString('team'),
            slug: 'علی-رضایی',
            locale: 'fa'
        );

        $repository = $this->createMock(SeoRepositoryInterface::class);
        $repository->method('findBySlugAndContext')->willReturn($seoMeta);

        $baseUrlProvider = $this->createMock(BaseUrlProviderInterface::class);
        $baseUrlProvider->method('getBaseUrl')->willReturn('');

        $service = new CanonicalResolverService($repository, $baseUrlProvider);
        $canonical = $service->resolveCanonical('علی-رضایی', 'team', 'en');

        $this->assertNotNull($canonical);
        $this->assertSame(
            'http://localhost/en/team/' . rawurlencode('علی-رضایی'),
            $canonical->value()
        );
    }
}
