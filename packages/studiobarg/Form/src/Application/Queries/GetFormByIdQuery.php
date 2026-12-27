<?php

declare(strict_types=1);

namespace Studiobarg\Form\Application\Queries;

/**
 * Query to retrieve a Form structure by ID.
 */
final class GetFormByIdQuery
{
    public function __construct(
        public readonly string $id,
    ) {
    }
}
