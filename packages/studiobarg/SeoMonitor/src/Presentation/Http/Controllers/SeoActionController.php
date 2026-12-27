<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Presentation\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Studiobarg\SeoMonitor\Application\Services\SeoActionException;
use Studiobarg\SeoMonitor\Application\Services\SeoActionService;
use Studiobarg\SeoMonitor\Application\Services\SeoActionSettings;
use Studiobarg\SeoMonitor\Infrastructure\Persistence\Models\EloquentAlert;

final class SeoActionController
{
    public function index(Request $request, SeoActionService $actions, SeoActionSettings $settings): View
    {
        Gate::authorize('viewAny', EloquentAlert::class);
        $filters = $request->validate([
            'status' => ['nullable', 'in:active,all,open,in_progress,completed,dismissed'],
            'scope' => ['nullable', 'in:local,gsc'],
            'url' => ['nullable', 'string', 'max:8192'],
        ]);

        $state = ! $settings->enabled() ? 'disabled' : ($actions->ready() ? 'ready' : 'migration_required');
        $status = $filters['status'] ?? 'active';
        $scope = $filters['scope'] ?? null;
        $url = $filters['url'] ?? null;
        $data = $state === 'ready' ? $actions->listing($status, $scope, $url) : null;

        return view('SeoMonitor::dashboard.actions.index', compact('state', 'data', 'status', 'scope', 'url'));
    }

    public function refresh(SeoActionService $actions): RedirectResponse
    {
        Gate::authorize('runScan', EloquentAlert::class);
        try {
            return redirect()->route($this->route())->with('action_refresh', $actions->refresh());
        } catch (SeoActionException $exception) {
            return redirect()->route($this->route())->with('action_error', $exception->getMessage());
        } catch (\Throwable) {
            return redirect()->route($this->route())->with('action_error', 'بروزرسانی پیشنهادها انجام نشد. تنظیمات و دیتابیس را بررسی کنید.');
        }
    }

    public function show(string $action, SeoActionService $actions, SeoActionSettings $settings): View
    {
        Gate::authorize('viewAny', EloquentAlert::class);
        abort_unless($settings->enabled() && $actions->ready(), 404);
        $item = $actions->find($action);
        abort_if($item === null, 404);
        $events = $actions->events($action);
        $evaluation = $actions->evaluation($item);
        $transitions = SeoActionService::TRANSITIONS[$item->status] ?? [];
        return view('SeoMonitor::dashboard.actions.show', compact('item', 'events', 'evaluation', 'transitions'));
    }

    public function transition(Request $request, string $action, SeoActionService $actions, SeoActionSettings $settings): RedirectResponse
    {
        Gate::authorize('runScan', EloquentAlert::class);
        abort_unless($settings->enabled() && $actions->ready() && $actions->find($action), 404);
        $data = $request->validate([
            'expected_status' => ['required', 'in:open,in_progress,completed,dismissed'],
            'status' => ['required', 'in:open,in_progress,completed,dismissed'],
            'note' => ['nullable', 'string', 'max:2000', 'required_if:status,completed,dismissed,open'],
        ]);
        try {
            $actions->transition($action, $data['expected_status'], $data['status'], (string) $request->user()->getAuthIdentifier(), $data['note'] ?? null);
            return redirect()->route($this->route() . '.show', $action)->with('action_success', 'وضعیت اقدام ثبت شد.');
        } catch (SeoActionException $exception) {
            return redirect()->route($this->route() . '.show', $action)->with('action_error', $exception->getMessage());
        } catch (\Throwable) {
            return redirect()->route($this->route() . '.show', $action)->with('action_error', 'ثبت وضعیت انجام نشد.');
        }
    }

    public function review(Request $request, string $action, SeoActionService $actions, SeoActionSettings $settings): RedirectResponse
    {
        Gate::authorize('runScan', EloquentAlert::class);
        abort_unless($settings->enabled() && $actions->ready() && $actions->find($action), 404);
        $data = $request->validate(['assessment' => ['required', 'string', 'max:2000']]);
        try {
            $actions->recordReview($action, (string) $request->user()->getAuthIdentifier(), $data['assessment']);
            return redirect()->route($this->route() . '.show', $action)->with('action_success', 'ارزیابی و شواهد موجود ثبت شد.');
        } catch (SeoActionException $exception) {
            return redirect()->route($this->route() . '.show', $action)->with('action_error', $exception->getMessage());
        } catch (\Throwable) {
            return redirect()->route($this->route() . '.show', $action)->with('action_error', 'ثبت ارزیابی انجام نشد.');
        }
    }

    private function route(): string
    {
        return (string) config('seo-monitor.route_name_prefix', 'admin.') . 'seo-monitor.actions';
    }
}
