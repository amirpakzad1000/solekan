<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\Handlers;

use Illuminate\Contracts\Events\Dispatcher;
use Studiobarg\Seo\Application\Commands\DeleteSeoCommand;
use Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface;
use Studiobarg\Seo\Domain\Events\SeoDeleted;
use Studiobarg\Seo\Domain\Ports\SeoEventPublisherInterface;

final class DeleteSeoHandler
{
    public function __construct(
        private readonly SeoRepositoryInterface $repository,
        private readonly SeoEventPublisherInterface|Dispatcher|null $eventPublisher = null,
    ) {
    }

    public function handle(DeleteSeoCommand $command): void
    {
        $seoMeta = $this->repository->findById($command->id);

        if ($seoMeta === null) {
            throw new \RuntimeException('SEO meta not found');
        }

        $seoableId = $seoMeta->seoableId();
        $seoableType = $seoMeta->seoableType();
        $context = $seoMeta->context()->value;
        $slug = $seoMeta->slug();

        $this->repository->delete($command->id);

        $event = new SeoDeleted($command->id, $seoableId, $seoableType, $context, $slug);

        if ($this->eventPublisher instanceof SeoEventPublisherInterface) {
            $this->eventPublisher->publish($event);
        } elseif ($this->eventPublisher instanceof Dispatcher) {
            $this->eventPublisher->dispatch($event);
        }
    }
}
