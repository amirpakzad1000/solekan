<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Application\Handlers;

use Illuminate\Contracts\Events\Dispatcher;
use RuntimeException;
use Studiobarg\Slug\Application\Commands\UpdateSlugCommand;
use Studiobarg\Slug\Domain\Entities\Slug;
use Studiobarg\Slug\Domain\Entities\SlugHistory;
use Studiobarg\Slug\Domain\Ports\SluggableResolverInterface;
use Studiobarg\Slug\Domain\Repositories\SlugHistoryRepositoryInterface;
use Studiobarg\Slug\Domain\Repositories\SlugRepositoryInterface;
use Studiobarg\Slug\Domain\ValueObjects\SlugLocale;
use Studiobarg\Slug\Domain\ValueObjects\SlugPattern;
use Studiobarg\Slug\Infrastructure\Generators\LaravelSlugGenerator;
use Studiobarg\Slug\Infrastructure\Resolvers\ConfigSluggableResolver;
use Studiobarg\Slug\Infrastructure\Resolvers\UniqueSlugResolver;

class UpdateSlugHandler
{
    public function __construct(
        private readonly SlugRepositoryInterface $slugRepository,
        private readonly SlugHistoryRepositoryInterface $historyRepository,
        private readonly LaravelSlugGenerator $generator,
        private readonly UniqueSlugResolver $resolver,
        private readonly Dispatcher $dispatcher,
        private readonly ?SluggableResolverInterface $sluggableResolver = null,
    ) {}

    public function handle(UpdateSlugCommand $command): Slug
    {
        $dto = $command->dto;
        $locale = new SlugLocale($dto->locale);

        $slug = $this->slugRepository->findByModel(
            $dto->modelType,
            $dto->modelId,
            $dto->locale,
        );

        if ($slug === null) {
            throw new RuntimeException(
                "Slug not found for [{$dto->modelType}:{$dto->modelId}] in locale [{$dto->locale}]"
            );
        }

        $oldSlugValue = $slug->getValue()->toString();

        $rawSlug = $this->generator->generate($dto->source, $dto->locale);

        $patternStr = $this->sluggableResolver
            ? $this->sluggableResolver->resolvePattern($dto->patternType)
            : (new ConfigSluggableResolver())->resolvePattern($dto->patternType);

        $pattern = new SlugPattern($patternStr);

        $slugValue = $pattern->resolve(array_merge(
            $dto->patternVariables,
            ['slug' => $rawSlug, 'locale' => $dto->locale]
        ));

        if ($slugValue->toString() === $oldSlugValue) {
            return $slug;
        }

        $uniqueValue = $this->resolver->resolve($slugValue, $locale, $slug->getId());

        $history = SlugHistory::record(
            slugId: (string) $slug->getId(),
            oldSlug: $oldSlugValue,
            newSlug: $uniqueValue->toString(),
            locale: $dto->locale,
        );
        $this->historyRepository->save($history);

        $slug->update($uniqueValue);
        $savedSlug = $this->slugRepository->save($slug);

        foreach ($slug->pullDomainEvents() as $event) {
            $this->dispatcher->dispatch($event);
        }

        return $savedSlug;
    }
}
