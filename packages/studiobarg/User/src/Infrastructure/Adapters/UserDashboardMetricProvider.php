<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Adapters;

use Illuminate\Support\Facades\Route;
use Studiobarg\Dashboard\Application\DTO\DashboardMetricDto;
use Studiobarg\Dashboard\Domain\Contracts\DashboardMetricProviderInterface;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;

final class UserDashboardMetricProvider implements DashboardMetricProviderInterface
{
    /**
     * @return array<DashboardMetricDto>
     */
    public function getMetrics(): array
    {
        try {
            $total = UserModel::query()->count();
        } catch (\Throwable) {
            $total = 0;
        }

        $isFa = app()->getLocale() === 'fa';
        $label = $isFa ? 'کاربران' : 'Users';
        $route = Route::has('admin.users.index') ? route('admin.users.index') : null;

        return [
            new DashboardMetricDto(
                key: 'users',
                label: $label,
                value: $total,
                icon: 'dw dw-user1',
                route: $route,
                order: 60
            ),
        ];
    }
}
