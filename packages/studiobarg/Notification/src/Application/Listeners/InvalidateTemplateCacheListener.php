<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Listeners;

use Illuminate\Support\Facades\Log;
use Studiobarg\Notification\Domain\Events\TemplateCreated;
use Studiobarg\Notification\Domain\Events\TemplateDeleted;
use Studiobarg\Notification\Domain\Events\TemplateUpdated;
use Studiobarg\Notification\Domain\Repositories\TemplateCacheRepositoryInterface;
use Throwable;

/**
 * InvalidateTemplateCacheListener
 * 
 * Domain Event Listener for surgical invalidation of notification template cache.
 */
final class InvalidateTemplateCacheListener
{
    public function __construct(
        private readonly TemplateCacheRepositoryInterface $cacheRepository,
    ) {}

    public function handle(TemplateCreated|TemplateUpdated|TemplateDeleted $event): void
    {
        try {
            $this->cacheRepository->invalidateTemplate($event->templateId, $event->code);
        } catch (Throwable $e) {
            Log::error('Failed to invalidate template cache: ' . $e->getMessage(), [
                'event' => get_class($event),
                'exception' => $e,
            ]);
        }
    }
}

