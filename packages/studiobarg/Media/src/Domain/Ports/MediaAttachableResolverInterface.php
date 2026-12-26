<?php

declare(strict_types=1);

namespace Studiobarg\Media\Domain\Ports;

use Spatie\MediaLibrary\HasMedia;

/**
 * Hexagonal Output Port for resolving polymorphic attachable target models.
 */
interface MediaAttachableResolverInterface
{
    public function resolve(?string $modelType, ?string $modelId): ?HasMedia;

    public function resolveClass(string $aliasOrClass): ?string;
}
