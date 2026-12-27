<?php

declare(strict_types=1);

namespace Studiobarg\Form\Application\Handlers;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use InvalidArgumentException;
use Studiobarg\Form\Application\Queries\ListAdminFormsQuery;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;

class ListAdminFormsHandler
{
    public function handle(object $query): LengthAwarePaginator
    {
        if (! $query instanceof ListAdminFormsQuery) {
            throw new InvalidArgumentException('Expected instance of ' . ListAdminFormsQuery::class);
        }

        return EloquentForm::withCount(['fields', 'submissions'])
            ->orderBy('created_at', 'desc')
            ->paginate($query->perPage);
    }
}
