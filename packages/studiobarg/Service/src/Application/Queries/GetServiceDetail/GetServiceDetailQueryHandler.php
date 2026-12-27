<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\Queries\GetServiceDetail;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Studiobarg\Service\Infrastructure\Models\ServiceModel;

class GetServiceDetailQueryHandler
{
    public function handle(GetServiceDetailQuery $query): ServiceModel
    {
        $service = ServiceModel::with($query->relations)->find($query->serviceId);

        if ($service === null) {
            throw (new ModelNotFoundException())->setModel(ServiceModel::class, [$query->serviceId]);
        }

        return $service;
    }
}
