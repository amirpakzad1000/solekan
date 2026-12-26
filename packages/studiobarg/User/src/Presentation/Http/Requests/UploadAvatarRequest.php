<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UploadAvatarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'avatar' => ['nullable', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            'profile_photo' => ['nullable', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if (!$this->hasFile('avatar') && !$this->hasFile('profile_photo')) {
                $validator->errors()->add('avatar', 'لطفاً یک تصویر برای آواتار انتخاب کنید.');
            }
        });
    }

    public function attributes(): array
    {
        return [
            'avatar' => 'تصویر پروفایل',
            'profile_photo' => 'تصویر پروفایل',
        ];
    }
}
