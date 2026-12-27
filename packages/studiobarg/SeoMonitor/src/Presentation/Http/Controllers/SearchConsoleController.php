<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Presentation\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Studiobarg\SeoMonitor\Application\Services\SearchConsoleException;
use Studiobarg\SeoMonitor\Application\Services\SearchConsoleReport;
use Studiobarg\SeoMonitor\Application\Services\SearchConsoleSettings;
use Studiobarg\SeoMonitor\Infrastructure\Persistence\Models\EloquentAlert;

final class SearchConsoleController
{
    public function __invoke(Request $request, SearchConsoleSettings $settings, SearchConsoleReport $report): View
    {
        Gate::authorize('viewAny', EloquentAlert::class);
        $filters = $request->validate([
            'keyword' => ['nullable', 'string', 'max:8192'],
            'range' => ['nullable', 'integer', 'in:7,28,90'],
            'page' => ['nullable', 'string', 'max:8192', 'regex:/^https?:\/\//i'],
        ]);
        $range = (int) ($filters['range'] ?? 28);
        $page = $filters['page'] ?? null;
        $keyword = $filters['keyword'] ?? null;
        $status = 'ready';
        $data = null;
        $property = null;

        if (! $settings->enabled()) {
            $status = 'disabled';
        } else {
            try {
                $property = $settings->property();
            } catch (SearchConsoleException) {
                $status = 'invalid_property';
            }

            if ($status === 'ready') {
                if (! Schema::hasTable('seo_gsc_days') || ! Schema::hasTable('seo_gsc_rows')) {
                    $status = 'migration_required';
                } else {
                    $data = $report->build($range, $page, $keyword);
                }
            }
        }

        return view('SeoMonitor::dashboard.search-console', compact('status', 'data', 'property', 'range', 'page'));
    }
}
