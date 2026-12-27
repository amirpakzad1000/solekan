<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Studiobarg\Notification\Domain\ValueObjects\NotificationChannel;

final class UpdateTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $templateId = (string) $this->route('id');

        return [
            'code' => [
                'required',
                'string',
                'max:100',
                Rule::unique('notification_templates', 'code')->ignore($templateId, 'id'),
            ],
            'channel' => [
                'required',
                'string',
                Rule::in(NotificationChannel::all()),
            ],
            'title_template' => ['nullable', 'string', 'max:255'],
            'body_template' => ['required', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'کد قالب الزامی است.',
            'code.unique' => 'این کد قالب قبلاً ثبت شده است.',
            'channel.required' => 'انتخاب کانال الزامی است.',
            'channel.in' => 'کانال انتخاب‌شده معتبر نیست.',
            'body_template.required' => 'متن قالب الزامی است.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
        ]);
    }
}
