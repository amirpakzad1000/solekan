<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Domain\Ports;

use Illuminate\Database\Eloquent\Relations\MorphToMany;

/** Opt into the shared taggables pivot. Legacy relations are not silently converted. */
interface TaggableModelInterface
{
    public function tags(): MorphToMany;
}
