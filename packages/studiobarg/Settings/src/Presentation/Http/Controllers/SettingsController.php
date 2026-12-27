<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Studiobarg\Settings\Application\UseCases\UpdateSetting;
use Studiobarg\Settings\Domain\Enums\SettingType;
use Studiobarg\Settings\Domain\Ports\SettingsMediaPortInterface;
use Studiobarg\Settings\Domain\Ports\SettingsSelectableOptionsPortInterface;
use Studiobarg\Settings\Domain\Repositories\SettingRepositoryInterface;
use Studiobarg\Settings\Domain\Services\SettingDomainService;
use Studiobarg\Settings\Infrastructure\Persistence\Models\SettingModel;
use Studiobarg\Settings\Presentation\Http\Requests\UpdateSettingRequest;
use Studiobarg\Settings\Presentation\Http\Requests\UpdateSettingsGroupRequest;

final class SettingsController extends Controller
{
    public function __construct(
        private readonly UpdateSetting $updateSetting,
        private readonly SettingRepositoryInterface $repository,
        private readonly SettingsMediaPortInterface $mediaPort,
        private readonly SettingsSelectableOptionsPortInterface $optionsPort,
        private readonly SettingDomainService $domainService,
    ) {}

    /**
     * Display settings dashboard grouped by group.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SettingModel::class);

        $allSettings = SettingModel::query()
            ->orderBy('group')
            ->orderBy('key')
            ->get();

        $settingsByGroup = $allSettings->groupBy('group');
        $allowedGroups = $this->allowedGroups();

        $activeTab = (string) $request->query('tab', $allowedGroups[0] ?? 'general');
        if (! in_array($activeTab, $allowedGroups, true)) {
            $activeTab = $allowedGroups[0] ?? 'general';
        }

        $mediaUrls = [];
        foreach ($allSettings as $settingModel) {
            if ($settingModel->getTypeEnum() === SettingType::IMAGE) {
                $mediaUrls[$settingModel->key] = $this->mediaPort->resolveUrl($settingModel->toDomainEntity());
            }
        }

        $rawHtmlKeys = (array) config('settings.raw_html_keys', []);
        $canManageRawHtml = Gate::allows('updateRawHtml', SettingModel::class);

        return view(config('settings.admin_view', 'settings::generic'), [
            'settingsByGroup' => $settingsByGroup,
            'activeTab' => $activeTab,
            'mediaUrls' => $mediaUrls,
            'serviceOptions' => config('settings.option_source') ? $this->optionsPort->getOptionsFor(config('settings.option_source')) : [],
            'rawHtmlKeys' => $rawHtmlKeys,
            'canManageRawHtml' => $canManageRawHtml,
        ]);
    }

    /**
     * Update settings of a specific group (bulk update).
     */
    public function updateGroup(UpdateSettingsGroupRequest $request, string $group): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', SettingModel::class);

        if (! in_array($group, $this->allowedGroups(), true)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => __('settings::messages.invalid_group')], 404);
            }

            return redirect()->back()->withErrors(['group' => __('settings::messages.invalid_group')]);
        }

        $sanitized = $request->sanitized();
        $settingsData = $sanitized['settings'];
        $files = $request->file('files') ?? [];
        $updatedBy = $this->resolveUpdatedBy($request);
        $rawHtmlKeys = (array) config('settings.raw_html_keys', []);
        $canManageRawHtml = Gate::allows('updateRawHtml', SettingModel::class);

        $groupSettings = $this->repository->findByGroup($group);

        foreach ($groupSettings as $setting) {
            $key = $setting->getKey();
            $type = $setting->getType();
            $uploadedFile = $files[$key] ?? null;
            $isRawHtmlKey = $this->domainService->isRawHtmlKey($key, $rawHtmlKeys);

            if ($isRawHtmlKey && ! $canManageRawHtml) {
                if (array_key_exists($key, $settingsData) || $uploadedFile !== null) {
                    abort(403, 'Only super administrators can update raw HTML/script settings.');
                }
                continue;
            }

            if ($type === SettingType::IMAGE) {
                if ($uploadedFile !== null) {
                    $this->updateSetting->handle(
                        key: $key,
                        value: null,
                        file: $uploadedFile,
                        updatedBy: $updatedBy,
                    );
                }
            } elseif (array_key_exists($key, $settingsData)) {
                $this->updateSetting->handle(
                    key: $key,
                    value: $settingsData[$key],
                    updatedBy: $updatedBy,
                    allowRawHtml: $isRawHtmlKey && $canManageRawHtml,
                );
            }
        }

        $message = __('settings::messages.saved');

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return redirect()
            ->route(config('settings.route_name_prefix', 'settings.') . 'index', ['tab' => $group])
            ->with('success', $message);
    }

    /**
     * Update a single setting.
     */
    public function update(UpdateSettingRequest $request, string $key): JsonResponse|RedirectResponse
    {
        $settingModel = SettingModel::where('key', $key)->firstOrFail();

        Gate::authorize('update', $settingModel);

        $rawHtmlKeys = (array) config('settings.raw_html_keys', []);
        $isRawHtmlKey = $this->domainService->isRawHtmlKey($key, $rawHtmlKeys);
        $canManageRawHtml = Gate::allows('updateRawHtml', SettingModel::class);

        if ($isRawHtmlKey && ! $canManageRawHtml) {
            abort(403, 'Only super administrators can update raw HTML/script settings.');
        }

        $this->updateSetting->handle(
            key: $key,
            value: $request->sanitizedValue(),
            file: $request->file('file'),
            updatedBy: $this->resolveUpdatedBy($request),
            allowRawHtml: $isRawHtmlKey && $canManageRawHtml,
        );

        $message = __('settings::messages.updated');

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return redirect()
            ->route(config('settings.route_name_prefix', 'settings.') . 'index', ['tab' => $settingModel->group])
            ->with('success', $message);
    }

    /**
     * Reset a setting group to configured defaults (POST only).
     */
    public function resetGroup(Request $request, string $group): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', SettingModel::class);

        if (! in_array($group, $this->allowedGroups(), true)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => __('settings::messages.invalid_group')], 404);
            }

            return redirect()->back()->withErrors(['group' => __('settings::messages.invalid_group')]);
        }

        $defaults = (array) config('settings.defaults', []);
        $rawHtmlKeys = (array) config('settings.raw_html_keys', []);
        $canManageRawHtml = Gate::allows('updateRawHtml', SettingModel::class);
        $updatedBy = $this->resolveUpdatedBy($request);

        foreach ($this->repository->findByGroup($group) as $setting) {
            $key = $setting->getKey();
            if ($this->domainService->isRawHtmlKey($key, $rawHtmlKeys) && ! $canManageRawHtml) {
                abort(403, 'Only super administrators can reset raw HTML/script settings.');
            }

            if (array_key_exists($key, $defaults)) {
                $this->updateSetting->handle(
                    key: $key,
                    value: $defaults[$key],
                    updatedBy: $updatedBy,
                    allowRawHtml: $this->domainService->isRawHtmlKey($key, $rawHtmlKeys) && $canManageRawHtml,
                );
            }
        }

        $message = __('settings::messages.reset');

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return redirect()->route(config('settings.route_name_prefix', 'settings.') . 'index', ['tab' => $group])->with('success', $message);
    }

    /**
     * Get settings for a group (AJAX).
     */
    public function getGroup(string $group): JsonResponse
    {
        Gate::authorize('viewAny', SettingModel::class);

        if (! in_array($group, $this->allowedGroups(), true)) {
            return response()->json(['success' => false, 'message' => __('settings::messages.invalid_group')], 404);
        }

        $settings = SettingModel::where('group', $group)->get();

        $data = [];
        foreach ($settings as $setting) {
            $entity = $setting->toDomainEntity();
            $data[$setting->key] = [
                'key' => $setting->key,
                'type' => $setting->type,
                'is_translatable' => (bool) $setting->is_translatable,
                'payload' => $setting->payload,
                'value' => $setting->getValue(),
                'media_url' => $setting->getTypeEnum() === SettingType::IMAGE
                    ? $this->mediaPort->resolveUrl($entity)
                    : null,
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * @return list<string>
     */
    private function allowedGroups(): array
    {
        $configured = array_keys((array) config('settings.groups', [
            'general' => 'General',
            'header' => 'Header',
            'footer' => 'Footer',
            'homepage' => 'Homepage',
        ]));

        return array_values(array_filter(array_map('strval', $configured)));
    }

    private function resolveUpdatedBy(Request $request): ?string
    {
        $id = $request->user()?->getAuthIdentifier();

        return $id !== null ? (string) $id : null;
    }
}
