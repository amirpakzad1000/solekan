<?php

declare(strict_types=1);

namespace Studiobarg\Media\Infrastructure\Adapters;

use Illuminate\Database\Eloquent\Relations\Relation;
use Spatie\MediaLibrary\HasMedia;
use Studiobarg\Media\Domain\Ports\MediaAttachableResolverInterface;

final class EloquentAttachableResolver implements MediaAttachableResolverInterface
{
    public function resolve(?string $modelType, ?string $modelId): ?HasMedia
    {
        if ($modelType === null || $modelType === '' || $modelId === null || $modelId === '') {
            return null;
        }

        $class = $this->resolveClass($modelType);
        if ($class === null || !class_exists($class) || !is_a($class, HasMedia::class, true)) {
            return null;
        }

        $model = $class::query()->find($modelId);

        return $model instanceof HasMedia ? $model : null;
    }

    public function resolveClass(string $aliasOrClass): ?string
    {
        $configured = (array) config('media.attachable_models', []);
        if (isset($configured[$aliasOrClass]) && is_string($configured[$aliasOrClass])) {
            return $configured[$aliasOrClass];
        }

        $morphed = Relation::getMorphedModel($aliasOrClass);
        if (is_string($morphed) && class_exists($morphed)) {
            return $morphed;
        }

        return class_exists($aliasOrClass) ? $aliasOrClass : null;
    }
}
