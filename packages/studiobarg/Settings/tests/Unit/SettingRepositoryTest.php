<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Studiobarg\Settings\Domain\Entities\Setting;
use Studiobarg\Settings\Domain\Enums\SettingType;
use Studiobarg\Settings\Domain\Repositories\SettingRepositoryInterface;
use Studiobarg\Settings\Domain\Services\SettingDomainService;
use Studiobarg\Settings\Infrastructure\Persistence\Repositories\SettingRepository;
use Tests\TestCase;

final class SettingRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_implements_repository_interface_and_persists_string_ids(): void
    {
        $repository = new SettingRepository(new SettingDomainService());
        self::assertInstanceOf(SettingRepositoryInterface::class, $repository);

        $setting = Setting::create(
            key: 'custom_notice',
            payload: ['value' => 'Hello'],
            type: SettingType::TEXT,
            group: 'general',
            isTranslatable: false,
            autoload: true,
            updatedBy: 'user-ulid-123',
        );

        $repository->save($setting);

        $loaded = $repository->findByKey('custom_notice');
        self::assertNotNull($loaded);
        self::assertNotEmpty($loaded->getId());
        self::assertSame('Hello', $loaded->getValue());
        self::assertSame('user-ulid-123', $loaded->getUpdatedBy());

        $repository->delete($loaded);
        self::assertFalse($repository->exists('custom_notice'));
    }
}
