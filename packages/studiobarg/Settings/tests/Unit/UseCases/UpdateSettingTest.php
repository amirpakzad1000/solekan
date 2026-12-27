<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Tests\Unit\UseCases;

use DomainException;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\TestCase;
use Studiobarg\Settings\Application\Contracts\SettingCacheInterface;
use Studiobarg\Settings\Application\UseCases\SyncSettingsCache;
use Studiobarg\Settings\Application\UseCases\UpdateSetting;
use Studiobarg\Settings\Domain\Entities\Setting;
use Studiobarg\Settings\Domain\Enums\SettingType;
use Studiobarg\Settings\Domain\Ports\SettingsEventPublisherInterface;
use Studiobarg\Settings\Domain\Ports\SettingsMediaPortInterface;
use Studiobarg\Settings\Domain\Repositories\SettingRepositoryInterface;
use Studiobarg\Settings\Domain\Services\SettingDomainService;
use Studiobarg\Settings\Infrastructure\Adapters\InMemorySelectableOptionsRegistry;

final class UpdateSettingTest extends TestCase
{
    public function test_it_throws_exception_when_setting_not_found(): void
    {
        $repository = $this->createMock(SettingRepositoryInterface::class);
        $repository->method('findByKey')->willReturn(null);

        $mediaPort = $this->createMock(SettingsMediaPortInterface::class);
        $publisher = $this->createMock(SettingsEventPublisherInterface::class);
        $publisher->expects($this->never())->method('publishUpdated');

        $cache = $this->createMock(SettingCacheInterface::class);
        $cache->expects($this->never())->method('refresh');

        $useCase = new UpdateSetting(
            $repository,
            $mediaPort,
            $publisher,
            new SettingDomainService(),
            new SyncSettingsCache($cache),
        );

        $this->expectException(DomainException::class);
        $useCase->handle('missing', 'value');
    }

    public function test_it_strips_xss_vectors_on_normal_settings_and_preserves_raw_html_when_allowed(): void
    {
        $domainService = new SettingDomainService();

        $sanitizedRich = $domainService->sanitizeValue(
            '<p>Safe</p><script>alert(1)</script><a href="javascript:alert(2)" onclick="steal()">Link</a>',
            SettingType::RICH_TEXT,
            allowRawHtml: false
        );

        self::assertStringNotContainsString('<script>', (string) $sanitizedRich);
        self::assertStringNotContainsString('onclick', (string) $sanitizedRich);
        self::assertStringNotContainsString('javascript:', (string) $sanitizedRich);
        self::assertStringContainsString('<p>Safe</p>', (string) $sanitizedRich);

        $rawHtml = '<script src="https://example.com/analytics.js"></script>';
        self::assertSame(
            $rawHtml,
            $domainService->sanitizeValue($rawHtml, SettingType::TEXTAREA, allowRawHtml: true)
        );
    }

    public function test_setting_entity_resolves_locale_values(): void
    {
        $setting = Setting::reconstitute(
            id: '01jabc',
            key: 'site_name',
            payload: ['fa' => 'برگ', 'en' => 'Barg'],
            type: SettingType::TEXT,
            group: 'general',
            isTranslatable: true,
        );

        self::assertSame('Barg', $setting->getValue('en'));
        self::assertSame('برگ', $setting->getValue('fa'));
    }

    public function test_selectable_options_registry_supports_multiple_sources_and_returns_empty_for_unknown(): void
    {
        $registry = new InMemorySelectableOptionsRegistry();
        $registry->registerSource('services', static fn (): array => [
            ['id' => 'srv-1', 'label' => 'Design', 'featured' => true],
        ]);
        $registry->registerSource('categories', static fn (): array => [
            ['id' => 'cat-1', 'label' => 'Branding'],
        ]);

        self::assertSame([['id' => 'srv-1', 'label' => 'Design', 'featured' => true]], $registry->getOptionsFor('services'));
        self::assertSame([['id' => 'cat-1', 'label' => 'Branding']], $registry->getOptionsFor('categories'));
        self::assertSame([], $registry->getOptionsFor('unknown'));
    }
}
