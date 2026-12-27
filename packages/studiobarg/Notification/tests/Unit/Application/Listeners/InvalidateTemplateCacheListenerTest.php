<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Tests\Unit\Application\Listeners;

use PHPUnit\Framework\TestCase;
use Studiobarg\Notification\Application\Listeners\InvalidateTemplateCacheListener;
use Studiobarg\Notification\Domain\Events\TemplateCreated;
use Studiobarg\Notification\Domain\Events\TemplateDeleted;
use Studiobarg\Notification\Domain\Events\TemplateUpdated;
use Studiobarg\Notification\Domain\Repositories\TemplateCacheRepositoryInterface;

final class InvalidateTemplateCacheListenerTest extends TestCase
{
    private TemplateCacheRepositoryInterface $cacheRepoMock;
    private InvalidateTemplateCacheListener $listener;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cacheRepoMock = $this->createMock(TemplateCacheRepositoryInterface::class);
        $this->listener = new InvalidateTemplateCacheListener($this->cacheRepoMock);
    }

    public function test_invalidates_cache_on_template_updated_with_code_rename(): void
    {
        $event = new TemplateUpdated(
            templateId: 'tmpl-100',
            code: 'new_code',
            previousCode: 'old_code',
        );

        $this->cacheRepoMock->expects($this->once())
            ->method('invalidateTemplate')
            ->with('tmpl-100', 'new_code');

        $this->listener->handle($event);
    }

    public function test_invalidates_cache_on_template_deleted(): void
    {
        $event = new TemplateDeleted(
            templateId: 'tmpl-200',
            code: 'deleted_code'
        );

        $this->cacheRepoMock->expects($this->once())
            ->method('invalidateTemplate')
            ->with('tmpl-200', 'deleted_code');

        $this->listener->handle($event);
    }

    public function test_flushes_and_invalidates_on_template_created(): void
    {
        $event = new TemplateCreated(
            templateId: 'tmpl-300',
            code: 'created_code'
        );

        $this->cacheRepoMock->expects($this->once())
            ->method('invalidateTemplate')
            ->with('tmpl-300', 'created_code');

        $this->listener->handle($event);
    }
}

