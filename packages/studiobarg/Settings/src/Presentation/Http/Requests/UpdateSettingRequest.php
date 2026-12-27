<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Studiobarg\Settings\Domain\Enums\SettingType;
use Studiobarg\Settings\Domain\Services\SettingDomainService;
use Studiobarg\Settings\Infrastructure\Persistence\Models\SettingModel;

final class UpdateSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        $key = (string) $this->route('key');
        $setting = SettingModel::where('key', $key)->first();

        if ($setting !== null) {
            return Gate::forUser($user)->allows('update', $setting);
        }

        if ($this->isRawHtmlKey($key) && ! Gate::forUser($user)->allows('updateRawHtml', SettingModel::class)) {
            return false;
        }

        return Gate::forUser($user)->allows('update', SettingModel::class);
    }

    public function rules(): array
    {
        $key = (string) $this->route('key');
        $setting = SettingModel::where('key', $key)->first();
        $domainService = app(SettingDomainService::class);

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
            'value' => ['nullable'],
            'file' => ['nullable', 'file', "mimes:{$allowedMimes}", "mimetypes:{$allowedMimeTypes}", "max:{$maxSizeKb}"],
        ];

        if ($setting !== null && $setting->is_translatable) {
            $locales = (array) config('settings.locales', ['fa', 'en']);
            $rules['value'] = ['nullable', 'array'];
            foreach ($locales as $locale) {
                $rules["value.{$locale}"] = match ($setting->getTypeEnum()) {
                    SettingType::BOOLEAN => ['nullable', 'boolean'],
                    SettingType::JSON => ['nullable', new ValidSettingJson()],
                    default => ['nullable', 'string'],
                };
                if ($setting->getTypeEnum() === SettingType::TEXT && $this->isUrlKey($key)) {
                    $rules["value.{$locale}"][] = $this->safeUrlRule($domainService);
                }
            }
        } elseif ($setting !== null) {
            $type = $setting->getTypeEnum();
            if ($type === SettingType::TEXT) {
                if ($this->isEmailKey($key)) {
                    $rules['value'] = ['nullable', 'email', 'max:255'];
                } elseif ($this->isUrlKey($key)) {
                    $rules['value'] = ['nullable', 'string', 'max:500', $this->safeUrlRule($domainService)];
                } elseif ($this->isColorKey($key)) {
                    $rules['value'] = ['nullable', 'string', 'regex:/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/'];
                } else {
                    $rules['value'] = ['nullable', 'string', 'max:255'];
                }
            } elseif ($type === SettingType::BOOLEAN) {
                $rules['value'] = ['nullable', 'boolean'];
            } elseif ($type === SettingType::JSON) {
                $rules['value'] = ['nullable', new ValidSettingJson()];
            } elseif ($type === SettingType::IMAGE) {
                $rules['value'] = ['nullable', 'string', 'max:2048', $this->safeUrlRule($domainService)];
            } elseif ($type === SettingType::RICH_TEXT) {
                $rules['value'] = ['nullable', 'string', 'max:20000'];
            } elseif ($type === SettingType::TEXTAREA) {
                $rules['value'] = ['nullable', 'string', 'max:3000'];
            }
        }

        if ($setting !== null && $setting->getTypeEnum() !== SettingType::IMAGE) {
            $rules['value'][] = 'present';
        }

        return $rules;
    }

    public function sanitizedValue(): mixed
    {
        $key = (string) $this->route('key');
        $setting = SettingModel::where('key', $key)->first();
        $value = $this->input('value');

        if ($setting === null || $value === null) {
            return $value;
        }

        $domainService = app(SettingDomainService::class);
        $type = $setting->getTypeEnum();
        $allowRawHtml = $this->isRawHtmlKey($key) && Gate::allows('updateRawHtml', SettingModel::class);

        if ($setting->is_translatable && is_array($value)) {
            $locales = (array) config('settings.locales', ['fa', 'en']);
            $sanitized = [];
            foreach ($locales as $locale) {
                $locKey = (string) $locale;
                if (array_key_exists($locKey, $value)) {
                    $sanitized[$locKey] = $type === SettingType::JSON ? $value[$locKey] : $domainService->sanitizeValue($value[$locKey], $type, $allowRawHtml);
                }
            }

            return $sanitized;
        }

        return $type === SettingType::JSON ? $value : $domainService->sanitizeValue($value, $type, $allowRawHtml);
    }

    private function isRawHtmlKey(string $key): bool
    {
        return in_array($key, (array) config('settings.raw_html_keys', []), true);
    }

    private function isEmailKey(string $key): bool
    {
        return $key === 'contact_email' || str_ends_with($key, '_email');
    }

    private function isUrlKey(string $key): bool
    {
        return str_starts_with($key, 'social_') || str_ends_with($key, '_url');
    }

    private function isColorKey(string $key): bool
    {
        return str_ends_with($key, '_color');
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
