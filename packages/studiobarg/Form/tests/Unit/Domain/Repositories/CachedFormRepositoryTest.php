<?php

declare(strict_types=1);

namespace Studiobarg\Form\Tests\Unit\Domain\Repositories;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;
use Studiobarg\Form\Application\Listeners\InvalidateFormCacheListener;
use Studiobarg\Form\Domain\Events\FormUpdated;
use Studiobarg\Form\Domain\Repositories\FormCacheRepositoryInterface;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Repositories\CachedFormRepository;

class CachedFormRepositoryTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_listener_calls_repository_invalidate_on_form_updated_event(): void
    {
        $repoMock = Mockery::mock(FormCacheRepositoryInterface::class);
        $repoMock
            ->shouldReceive('invalidate')
            ->once()
            ->with('form-123', 'contact-us');

        $listener = new InvalidateFormCacheListener($repoMock);
        $event = new FormUpdated('form-123', 'contact-us');

        $listener->handle($event);
        $this->assertTrue(true);
    }

    public function test_invalidate_rotates_generation_without_tags_or_global_flush(): void
    {
        $cacheMock = Mockery::mock(CacheRepository::class);
        $cacheMock->shouldReceive('forever')
            ->once()
            ->with('forms:v2:generation', Mockery::on(fn ($value) => is_string($value) && strlen($value) === 32));

        (new CachedFormRepository($cacheMock))->invalidate('form-999', 'contact-us');
        $this->assertTrue(true);
    }
}
