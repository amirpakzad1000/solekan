<?php

declare(strict_types=1);

namespace Studiobarg\Form\Application\Queries;

final class ListAdminFormsQuery
{
    public function __construct(
        public readonly int $perPage = 15,
    ) {
    }
}
