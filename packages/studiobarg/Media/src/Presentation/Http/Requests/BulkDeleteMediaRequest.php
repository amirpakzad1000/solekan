<?php

declare(strict_types=1);

namespace Studiobarg\Media\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BulkDeleteMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Authorization handled by middleware
    }

    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'string', 'exists:media,id'],
            'detach' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'ids.required' => 'حداقل یک فایل باید انتخاب شود.',
            'ids.array' => 'لیست فایل‌ها معتبر نیست.',
            'ids.min' => 'حداقل یک فایل باید انتخاب شود.',
            'ids.*.exists' => 'یکی از فایل‌های انتخاب شده یافت نشد.',
        ];
    }
}

