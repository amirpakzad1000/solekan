<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Studiobarg\Settings\Domain\Enums\SettingType;
use Studiobarg\Settings\Infrastructure\Persistence\Models\SettingModel;

final class StoreSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        $key = (string) $this->input('key', '');
        if (
            $key !== ''
            && in_array($key, (array) config('settings.raw_html_keys', []), true)
            && ! Gate::forUser($user)->allows('updateRawHtml', SettingModel::class)
        ) {
            return false;
        }

        return Gate::forUser($user)->allows('update', SettingModel::class);
    }

    public function rules(): array
    {
        return [
            'key' => ['required', 'string', 'max:255', 'unique:settings,key'],
            'value' => ['required'],
            'type' => ['required', 'string', Rule::in(SettingType::values())],
            'group' => ['required', 'string', 'max:50'],
            'autoload' => ['boolean'],
        ];
    }
}
