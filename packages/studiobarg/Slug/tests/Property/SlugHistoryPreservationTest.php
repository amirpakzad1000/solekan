<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Tests\Property;

use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Studiobarg\Slug\Application\Commands\GenerateSlugCommand;
use Studiobarg\Slug\Application\Commands\UpdateSlugCommand;
use Studiobarg\Slug\Application\Handlers\GenerateSlugHandler;
use Studiobarg\Slug\Application\Handlers\UpdateSlugHandler;
use Studiobarg\Slug\Application\Services\EntitySlugSyncService;
use Studiobarg\Slug\Domain\Entities\Slug;
use Studiobarg\Slug\Domain\Enums\SlugStatus;
use Studiobarg\Slug\Domain\Repositories\SlugRepositoryInterface;
use Studiobarg\Slug\Domain\ValueObjects\SlugLocale;
use Studiobarg\Slug\Domain\ValueObjects\SlugValue;

final class SlugHistoryPreservationTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private const ITERATIONS = 100;
    private const MAX_SLUG_LENGTH = 250;

    #[Test]
    public function update_slug_handler_called_only_for_locales_with_changed_title(): void
    {
        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $translations = [];
            $oldTranslations = [];
            $changedLocales = [];

            foreach (['fa', 'en'] as $locale) {
                $oldTitle = 'old-' . bin2hex(random_bytes(8));
                $changed = (bool) random_int(0, 1);
                $newTitle = $changed ? 'new-' . bin2hex(random_bytes(8)) : $oldTitle;

                if ($changed) {
                    $changedLocales[] = $locale;
                }

                $translations[$locale] = ['title' => $newTitle];
                $oldTranslations[$locale] = ['title' => $oldTitle];
            }

            $existing = Slug::reconstitute(
                id: 'slug-1',
                modelType: 'entity',
                modelId: 'id-1',
                value: new SlugValue('fa/old'),
                locale: new SlugLocale('fa', ['fa', 'en']),
                status: SlugStatus::Active,
                createdAt: new \DateTimeImmutable(),
                updatedAt: new \DateTimeImmutable(),
            );

            $repo = Mockery::mock(SlugRepositoryInterface::class);
            $repo->shouldReceive('findByModel')->andReturn($existing);

            $genHandler = Mockery::mock(GenerateSlugHandler::class);
            $updHandler = Mockery::mock(UpdateSlugHandler::class);

            $calledLocales = [];
            $updHandler->shouldReceive('handle')
                ->andReturnUsing(function (UpdateSlugCommand $cmd) use (&$calledLocales, $existing): Slug {
                    $calledLocales[] = $cmd->dto->locale;
                    $this->assertLessThanOrEqual(self::MAX_SLUG_LENGTH, mb_strlen($cmd->dto->source));
                    return $existing;
                });

            $service = new EntitySlugSyncService($genHandler, $updHandler, $repo, Mockery::mock(LoggerInterface::class));
            $service->syncUpdated('entity', 'id-1', $translations, $oldTranslations, 'default');

            sort($changedLocales);
            sort($calledLocales);
            $this->assertSame($changedLocales, $calledLocales);
        }
    }
}
