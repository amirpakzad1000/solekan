<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Studiobarg\Settings\Domain\Enums\SettingType;
use Studiobarg\Settings\Domain\Services\SettingDomainService;
use Studiobarg\Settings\Infrastructure\Persistence\Models\SettingModel;

final class UpdateSettingsGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null || ! Gate::forUser($user)->allows('update', SettingModel::class)) {
            return false;
        }

        $rawHtmlKeys = (array) config('settings.raw_html_keys', []);
        if ($rawHtmlKeys !== []) {
            $submittedKeys = array_unique(array_merge(
                array_keys((array) $this->input('settings', [])),
                array_keys((array) $this->file('files', []))
            ));

            foreach ($submittedKeys as $submittedKey) {
                if (
                    in_array((string) $submittedKey, $rawHtmlKeys, true)
                    && ! Gate::forUser($user)->allows('updateRawHtml', SettingModel::class)
                ) {
                    return false;
                }
            }
        }

        return true;
    }

    public function rules(): array
    {
        $group = (string) $this->route('group');
        $domainService = app(SettingDomainService::class);
        $locales = (array) config('settings.locales', ['fa', 'en']);

        $allowedMimes = implode(',', (array) config('settings.uploads.allowed_mimes', ['jpg', 'jpeg', 'png', 'webp', 'gif', 'ico']));
        $allowedMimeTypes = implode(',', (array) config('settings.uploads.allowed_mimetypes', [
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/gif',
            'image/x-icon',
            'image/vnd.microsoft.icon',
        ]));
        $maxSizeKb = max(1, (int) config('settings.uploads.max_size_kb', 5120));

        $rules = [
            'settings' => ['sometimes', 'array'],
            'files' => ['sometimes', 'array'],
        ];

        $settings = SettingModel::where('group', $group)->get();

        foreach ($settings as $setting) {
            $key = $setting->key;
            $type = $setting->getTypeEnum();
            $path = str_replace('.', '\\.', $key);

            if ($setting->is_translatable) {
                $rules["settings.{$path}"] = ['nullable', 'array'];
                foreach ($locales as $locale) {
                    $rules["settings.{$path}.{$locale}"] = match ($type) {
                        SettingType::BOOLEAN => ['nullable', 'boolean'],
                        SettingType::JSON => ['nullable', new \Studiobarg\Settings\Presentation\Http\Requests\ValidSettingJson()],
                        default => ['nullable', 'string'],
                    };
                    if ($type === SettingType::TEXT) {
                        $rules["settings.{$path}.{$locale}"][] = 'max:255';
                        if (str_starts_with($key, 'social_') || str_ends_with($key, '_url')) {
                            $rules["settings.{$path}.{$locale}"][] = $this->safeUrlRule($domainService);
                        }
                    }
                }
                continue;
            }

            switch ($type) {
                case SettingType::BOOLEAN:
                    $rules["settings.{$path}"] = ['nullable', 'boolean'];
                    break;

                case SettingType::IMAGE:
                    $rules["files.{$path}"] = [
                        'nullable',
                        'file',
                        "mimes:{$allowedMimes}",
                        "mimetypes:{$allowedMimeTypes}",
                        "max:{$maxSizeKb}",
                    ];
                    break;

                case SettingType::TEXT:
                    if ($key === 'contact_email' || str_ends_with($key, '_email')) {
                        $rules["settings.{$path}"] = ['nullable', 'email', 'max:255'];
                    } elseif ($key === 'contact_phone' || str_ends_with($key, '_phone')) {
                        $rules["settings.{$path}"] = ['nullable', 'string', 'max:50'];
                    } elseif (str_starts_with($key, 'social_') || str_ends_with($key, '_url')) {
                        $rules["settings.{$path}"] = ['nullable', 'string', 'max:500', $this->safeUrlRule($domainService)];
                    } elseif (str_ends_with($key, '_color')) {
                        $rules["settings.{$path}"] = ['nullable', 'string', 'regex:/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/'];
                    } else {
                        $rules["settings.{$path}"] = ['nullable', 'string', 'max:255'];
                    }
                    break;

                case SettingType::TEXTAREA:
                    $rules["settings.{$path}"] = ['nullable', 'string', 'max:3000'];
                    break;

                case SettingType::RICH_TEXT:
                    $rules["settings.{$path}"] = ['nullable', 'string', 'max:20000'];
                    break;

                case SettingType::JSON:
                    $rules["settings.{$path}"] = ['nullable', new ValidSettingJson()];
                    break;
            }
        }

        return $rules;
    }

    /**
     * Get validated and sanitized data for setting updates.
     */
    public function sanitized(): array
    {
        $group = (string) $this->route('group');
        $settings = SettingModel::where('group', $group)->get()->keyBy('key');
        $domainService = app(SettingDomainService::class);
        $locales = (array) config('settings.locales', ['fa', 'en']);
        $rawHtmlKeys = (array) config('settings.raw_html_keys', []);
        $canManageRawHtml = Gate::allows('updateRawHtml', SettingModel::class);

        $rawSettings = (array) $this->input('settings', []);
        $sanitizedSettings = [];

        foreach ($settings as $key => $setting) {
            $type = $setting->getTypeEnum();
            $allowRawHtml = $domainService->isRawHtmlKey((string) $key, $rawHtmlKeys) && $canManageRawHtml;

            if ($type === SettingType::IMAGE) {
                continue;
            }

            if (! array_key_exists($key, $rawSettings)) {
                continue;
            }

            $val = $rawSettings[$key];

            if ($setting->is_translatable) {
                $localized = [];
                foreach ($locales as $locale) {
                    $locKey = (string) $locale;
                    if (is_array($val) && array_key_exists($locKey, $val)) {
                        $localized[$locKey] = $type === SettingType::JSON ? $val[$locKey] : $domainService->sanitizeValue($val[$locKey], $type, $allowRawHtml);
                    }
                }
                $sanitizedSettings[$key] = $localized;
            } else {
                $sanitizedSettings[$key] = $type === SettingType::JSON ? $val : $domainService->sanitizeValue($val, $type, $allowRawHtml);
            }
        }

        return [
            'settings' => $sanitizedSettings,
            'files' => $this->file('files') ?? [],
        ];
    }

    private function safeUrlRule(SettingDomainService $domainService): \Closure
    {
        return static function (string $attribute, mixed $value, \Closure $fail) use ($domainService): void {
            if (is_string($value) && trim($value) !== '' && ! $domainService->isSafeUrl($value)) {
                $fail("The {$attribute} contains an unsafe URL scheme.");
            }
        };
    }
}
