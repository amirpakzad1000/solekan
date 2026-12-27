<?php

declare(strict_types=1);

namespace Studiobarg\Form\Infrastructure\Adapters;

use Illuminate\Support\Facades\Route;
use Studiobarg\Dashboard\Application\DTO\DashboardMetricDto;
use Studiobarg\Dashboard\Domain\Contracts\DashboardMetricProviderInterface;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormSubmission;

final class FormDashboardMetricProvider implements DashboardMetricProviderInterface
{
    /**
     * @return array<DashboardMetricDto>
     */
    public function getMetrics(): array
    {
        try {
            $total = EloquentFormSubmission::query()->count();
        } catch (\Throwable) {
            $total = 0;
        }

        $isFa = app()->getLocale() === 'fa';
        $label = $isFa ? 'پیام‌ها و فرم‌ها' : 'Forms & Inquiries';
        $route = Route::has('admin.forms.index') ? route('admin.forms.index') : null;

        return [
            new DashboardMetricDto(
                key: 'inquiries',
                label: $label,
                value: $total,
                icon: 'dw dw-email-1',
                route: $route,
                order: 40
            ),
        ];
    }
}
