<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\Queries\GetTrashedServices;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Studiobarg\Service\Infrastructure\Models\ServiceModel;

class GetTrashedServicesQueryHandler
{
    public function handle(GetTrashedServicesQuery $query): LengthAwarePaginator
    {
        return ServiceModel::onlyTrashed()
            ->with(['translations'])
            ->latest('deleted_at')
            ->paginate($query->perPage);
    }
}
