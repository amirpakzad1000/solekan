<?php

declare(strict_types=1);

namespace Studiobarg\Form\Application\Listeners;

use Studiobarg\Form\Domain\Events\FormCreated;
use Studiobarg\Form\Domain\Events\FormUpdated;
use Studiobarg\Form\Domain\Repositories\FormCacheRepositoryInterface;

/**
 * Listens for FormCreated / FormUpdated domain events to perform surgical cache invalidation.
 */
class InvalidateFormCacheListener
{
    public function __construct(
        private readonly FormCacheRepositoryInterface $cacheRepository
    ) {
    }

    public function handle(FormUpdated|FormCreated $event): void
    {
        $this->cacheRepository->invalidate($event->formId, $event->formSlug);
    }
}
