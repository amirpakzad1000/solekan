<?php
namespace Studiobarg\Service\Application\Queries\GetServiceById;

use Studiobarg\Service\Infrastructure\Models\ServiceModel;

class GetServiceByIdQueryHandler
{
    public function handle(GetServiceByIdQuery $query): ?ServiceModel
    {
        // استفاده مستقیم از الکوئنت برای عملیات Read
        // لود کردن روابط (Eager Loading) برای جلوگیری از مشکل N+1
        return ServiceModel::with(['translations', 'sections', 'plans', 'tags'])
            ->where('id', $query->id)
            ->firstOrFail();
    }
}
