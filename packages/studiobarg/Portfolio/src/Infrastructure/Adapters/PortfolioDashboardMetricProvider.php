<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Infrastructure\Adapters;

use Illuminate\Support\Facades\Route;
use Studiobarg\Dashboard\Application\DTO\DashboardMetricDto;
use Studiobarg\Dashboard\Domain\Contracts\DashboardMetricProviderInterface;
use Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel;

final class PortfolioDashboardMetricProvider implements DashboardMetricProviderInterface
{
    /**
     * @return array<DashboardMetricDto>
     */
    public function getMetrics(): array
    {
        try {
            $total = PortfolioModel::query()->count();
        } catch (\Throwable) {
            $total = 0;
        }

        $isFa = app()->getLocale() === 'fa';
        $label = $isFa ? 'نمونه‌کارها' : 'Portfolios';
        $route = Route::has('admin.portfolios.index') ? route('admin.portfolios.index') : null;

        return [
            new DashboardMetricDto(
                key: 'portfolios',
                label: $label,
                value: $total,
                icon: 'dw dw-briefcase',
                route: $route,
                order: 20
            ),
        ];
    }
}
