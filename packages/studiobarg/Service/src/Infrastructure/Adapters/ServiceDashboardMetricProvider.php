<?php

declare(strict_types=1);

namespace Studiobarg\Service\Infrastructure\Adapters;

use Illuminate\Support\Facades\Route;
use Studiobarg\Dashboard\Application\DTO\DashboardMetricDto;
use Studiobarg\Dashboard\Domain\Contracts\DashboardMetricProviderInterface;
use Studiobarg\Service\Infrastructure\Models\ServiceModel;

final class ServiceDashboardMetricProvider implements DashboardMetricProviderInterface
{
    /**
     * @return array<DashboardMetricDto>
     */
    public function getMetrics(): array
    {
        try {
            $total = ServiceModel::query()->count();
        } catch (\Throwable) {
            $total = 0;
        }

        $isFa = app()->getLocale() === 'fa';
        $label = $isFa ? 'خدمات' : 'Services';
        $route = Route::has('admin.services.index') ? route('admin.services.index') : null;

        return [
            new DashboardMetricDto(
                key: 'services',
                label: $label,
                value: $total,
                icon: 'dw dw-layers',
                route: $route,
                order: 30
            ),
        ];
    }
}
