<?php

declare(strict_types=1);

namespace Studiobarg\Team\Infrastructure\Adapters;

use Illuminate\Support\Facades\Route;
use Studiobarg\Dashboard\Application\DTO\DashboardMetricDto;
use Studiobarg\Dashboard\Domain\Contracts\DashboardMetricProviderInterface;
use Studiobarg\Team\Infrastructure\Models\TeamMemberModel;

final class TeamDashboardMetricProvider implements DashboardMetricProviderInterface
{
    /**
     * @return array<DashboardMetricDto>
     */
    public function getMetrics(): array
    {
        try {
            $total = TeamMemberModel::query()->active()->count();
        } catch (\Throwable) {
            $total = 0;
        }

        $isFa = app()->getLocale() === 'fa';
        $label = $isFa ? 'اعضای تیم' : 'Team Members';
        $route = Route::has('admin.team.index') ? route('admin.team.index') : null;

        return [
            new DashboardMetricDto(
                key: 'team',
                label: $label,
                value: $total,
                icon: 'dw dw-user-11',
                route: $route,
                order: 35,
            ),
        ];
    }
}
