<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\Queries;

final class GetMediaQuery
{
    public function __construct(
        public readonly string $mediaId
    ) {
    }
}

