<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Application\Handlers;

use Illuminate\Contracts\Events\Dispatcher;
use Studiobarg\Slug\Application\Commands\GenerateSlugCommand;
use Studiobarg\Slug\Domain\Entities\Slug;
use Studiobarg\Slug\Domain\Ports\SluggableResolverInterface;
use Studiobarg\Slug\Domain\Repositories\SlugRepositoryInterface;
use Studiobarg\Slug\Domain\ValueObjects\SlugLocale;
use Studiobarg\Slug\Domain\ValueObjects\SlugPattern;
use Studiobarg\Slug\Infrastructure\Generators\LaravelSlugGenerator;
use Studiobarg\Slug\Infrastructure\Resolvers\ConfigSluggableResolver;
use Studiobarg\Slug\Infrastructure\Resolvers\UniqueSlugResolver;

class GenerateSlugHandler
{
    public function __construct(
        private readonly SlugRepositoryInterface $slugRepository,
        private readonly LaravelSlugGenerator $generator,
        private readonly UniqueSlugResolver $resolver,
        private readonly Dispatcher $dispatcher,
        private readonly ?SluggableResolverInterface $sluggableResolver = null,
    ) {}

    public function handle(GenerateSlugCommand $command): Slug
    {
        $dto = $command->dto;
        $locale = new SlugLocale($dto->locale);

        $rawSlug = $this->generator->generate($dto->source, $dto->locale);

        $patternStr = $this->sluggableResolver
            ? $this->sluggableResolver->resolvePattern($dto->patternType)
            : (new ConfigSluggableResolver())->resolvePattern($dto->patternType);

        $pattern = new SlugPattern($patternStr);

        $slugValue = $pattern->resolve(array_merge(
            $dto->patternVariables,
            ['slug' => $rawSlug, 'locale' => $dto->locale]
        ));

        $uniqueValue = $this->resolver->resolve($slugValue, $locale);

        $slug = Slug::create(
            modelType: $dto->modelType,
            modelId: $dto->modelId,
            value: $uniqueValue,
            locale: $locale,
        );

        $savedSlug = $this->slugRepository->save($slug);

        foreach ($slug->pullDomainEvents() as $event) {
            $this->dispatcher->dispatch($event);
        }

        return $savedSlug;
    }
}
