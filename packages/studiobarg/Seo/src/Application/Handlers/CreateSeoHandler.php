<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\Handlers;

use Illuminate\Contracts\Events\Dispatcher;
use Studiobarg\Seo\Application\Commands\CreateSeoCommand;
use Studiobarg\Seo\Application\Factories\SeoFactory;
use Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface;
use Studiobarg\Seo\Domain\Entities\SeoMeta;
use Studiobarg\Seo\Domain\Events\SeoCreated;
use Studiobarg\Seo\Domain\Ports\SeoEventPublisherInterface;

final readonly class CreateSeoHandler
{
    public function __construct(
        private SeoRepositoryInterface $repository,
        private SeoEventPublisherInterface|Dispatcher|null $eventPublisher = null,
        private ?SeoFactory $factory = null,
    ) {
    }

    public function handle(CreateSeoCommand $command): SeoMeta
    {
        $factory = $this->factory ?? new SeoFactory();
        $seoMeta = $factory->createFromDto($command->dto);

        $this->repository->save($seoMeta);

        $event = new SeoCreated(
            $seoMeta->id(),
            $seoMeta->seoableId(),
            $seoMeta->seoableType(),
            $seoMeta->context()->value,
            $seoMeta->slug()
        );

        if ($this->eventPublisher instanceof SeoEventPublisherInterface) {
            $this->eventPublisher->publish($event);
        } elseif ($this->eventPublisher instanceof Dispatcher) {
            $this->eventPublisher->dispatch($event);
        }

        return $seoMeta;
    }
}
