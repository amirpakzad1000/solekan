<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Tests\Property;

use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Studiobarg\Slug\Application\Commands\GenerateSlugCommand;
use Studiobarg\Slug\Application\Handlers\GenerateSlugHandler;
use Studiobarg\Slug\Application\Handlers\UpdateSlugHandler;
use Studiobarg\Slug\Application\Services\EntitySlugSyncService;
use Studiobarg\Slug\Domain\Entities\Slug;
use Studiobarg\Slug\Domain\Repositories\SlugRepositoryInterface;

final class SlugRetryMechanismTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private const ITERATIONS = 50;
    private const MAX_RETRIES = 3;

    #[Test]
    public function sync_created_retries_on_transient_failures_and_isolates_persistent_errors(): void
    {
        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $failCount = random_int(0, self::MAX_RETRIES + 1);
            $calls = 0;

            $repo = Mockery::mock(SlugRepositoryInterface::class);
            $repo->shouldReceive('findByModel')->once()->andReturn(null);

            $genHandler = Mockery::mock(GenerateSlugHandler::class);
            $genHandler->shouldReceive('handle')
                ->andReturnUsing(function (GenerateSlugCommand $cmd) use (&$calls, $failCount): Slug {
                    $calls++;
                    if ($calls <= $failCount) {
                        throw new \RuntimeException('Transient failure');
                    }
                    $reflection = new \ReflectionClass(Slug::class);
                    return $reflection->newInstanceWithoutConstructor();
                });

            $updHandler = Mockery::mock(UpdateSlugHandler::class);
            $logger = Mockery::mock(LoggerInterface::class);
            if ($failCount >= self::MAX_RETRIES) {
                $logger->shouldReceive('error')->once();
            } else {
                $logger->shouldNotReceive('error');
            }

            $service = new EntitySlugSyncService($genHandler, $updHandler, $repo, $logger);
            $service->syncCreated(
                modelType: 'entity',
                modelId: 'id-' . $i,
                translations: ['en' => ['title' => 'Sample Title']],
                patternType: 'default',
                maxRetries: self::MAX_RETRIES,
                retryDelaySeconds: 0,
            );

            $expectedCalls = min($failCount + 1, self::MAX_RETRIES);
            $this->assertSame($expectedCalls, $calls);
        }
    }
}
