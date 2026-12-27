<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Presentation\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Studiobarg\SeoMonitor\Application\Services\SearchConsoleException;
use Studiobarg\SeoMonitor\Application\Services\UrlInspectionService;
use Studiobarg\SeoMonitor\Application\Services\UrlInspectionSettings;
use Studiobarg\SeoMonitor\Infrastructure\Persistence\Models\EloquentAlert;

final class UrlInspectionController
{
    public function index(Request $request, UrlInspectionSettings $settings, UrlInspectionService $service): View
    {
        Gate::authorize('viewAny', EloquentAlert::class);
        $filters = $request->validate([
            'url' => ['nullable', 'string', 'max:8192'],
            'status' => ['nullable', 'in:indexed,not_indexed,unknown,pending,mismatch'],
        ]);
        $url = $filters['url'] ?? null;
        $status = $filters['status'] ?? null;
        $state = 'ready';
        $data = null;
        $property = null;
        $urlEligible = false;
        $limit = $settings->dailyLimit();

        if (! $settings->enabled()) {
            $state = 'disabled';
        } else {
            try {
                $property = $settings->property();
            } catch (SearchConsoleException) {
                $state = 'invalid_property';
            }
            if ($state === 'ready') {
                if (! $this->tablesExist()) {
                    $state = 'migration_required';
                } else {
                    $urlEligible = $url === null || $settings->allows($url);
                    $data = $service->report($url, $status);
                }
            }
        }

        return view('SeoMonitor::dashboard.url-inspection', compact(
            'state', 'data', 'property', 'url', 'status', 'urlEligible', 'limit',
        ));
    }

    public function inspect(Request $request, UrlInspectionSettings $settings, UrlInspectionService $service): RedirectResponse
    {
        Gate::authorize('runScan', EloquentAlert::class);
        $data = $request->validate(['url' => ['required', 'string', 'max:8192']]);
        $url = $data['url'];
        $route = (string) config('seo-monitor.route_name_prefix', 'admin.') . 'seo-monitor.url-inspection';

        try {
            $settings->assertEnabled();
            if (! $this->tablesExist()) {
                throw new SearchConsoleException('Run the URL Inspection migrations first.');
            }
            $service->inspect($url);

            return redirect()->route($route, ['url' => $url])->with('inspection_success', 'پاسخ گوگل دریافت و ذخیره شد.');
        } catch (SearchConsoleException $exception) {
            return redirect()->route($route, ['url' => $url])->with('inspection_error', $exception->getMessage());
        } catch (\Throwable) {
            return redirect()->route($route, ['url' => $url])->with('inspection_error', 'بررسی انجام نشد. تنظیمات، دیتابیس و دسترسی را بررسی کنید.');
        }
    }

    private function tablesExist(): bool
    {
        return Schema::hasTable('seo_gsc_inspections') && Schema::hasTable('seo_gsc_inspection_usage');
    }
}
