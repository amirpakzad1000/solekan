<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\Handlers;

use Illuminate\Contracts\Events\Dispatcher;
use Studiobarg\Seo\Application\Commands\UpdateSeoCommand;
use Studiobarg\Seo\Application\Factories\SeoFactory;
use Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface;
use Studiobarg\Seo\Domain\Entities\SeoMeta;
use Studiobarg\Seo\Domain\Events\SeoUpdated;
use Studiobarg\Seo\Domain\Ports\SeoEventPublisherInterface;

final readonly class UpdateSeoHandler
{
    public function __construct(
        private SeoRepositoryInterface $repository,
        private SeoEventPublisherInterface|Dispatcher|null $eventPublisher = null,
        private ?SeoFactory $factory = null,
    ) {
    }

    public function handle(UpdateSeoCommand $command): SeoMeta
    {
        $seoMeta = $this->repository->findById($command->id);

        if ($seoMeta === null) {
            throw new \RuntimeException("SEO meta record [{$command->id}] not found");
        }

        $factory = $this->factory ?? new SeoFactory();
        $oldSlug = $seoMeta->slug();
        $changes = $seoMeta->applyUpdate($command->dto);

        // Record slug transition in slug history if slug changed
        if (isset($changes['slug'])) {
            $history = $factory->createSlugHistory($seoMeta->id(), $oldSlug, $changes['slug']);
            $this->repository->saveSlugHistory($history);
            $changes['old_slug'] = $oldSlug;
        }

        $this->repository->save($seoMeta);

        $event = new SeoUpdated(
            $seoMeta->id(),
            $seoMeta->seoableId(),
            $seoMeta->seoableType(),
            $seoMeta->context()->value,
            $seoMeta->slug(),
            $changes
        );

        if ($this->eventPublisher instanceof SeoEventPublisherInterface) {
            $this->eventPublisher->publish($event);
        } elseif ($this->eventPublisher instanceof Dispatcher) {
            $this->eventPublisher->dispatch($event);
        }

        return $seoMeta;
    }
}
