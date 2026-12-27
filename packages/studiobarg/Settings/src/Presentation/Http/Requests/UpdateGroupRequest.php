<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Studiobarg\Settings\Infrastructure\Persistence\Models\SettingModel;

final class UpdateGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null || ! Gate::forUser($user)->allows('update', SettingModel::class)) {
            return false;
        }

        $rawHtmlKeys = (array) config('settings.raw_html_keys', []);
        foreach (array_keys((array) $this->input('settings', [])) as $key) {
            if (
                in_array((string) $key, $rawHtmlKeys, true)
                && ! Gate::forUser($user)->allows('updateRawHtml', SettingModel::class)
            ) {
                return false;
            }
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable'],
            'autoload' => ['sometimes', 'array'],
            'autoload.*' => ['boolean'],
        ];
    }
}
