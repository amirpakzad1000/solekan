<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;

final class UpdateUserRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('mobile') && $this->mobile) {
            $normalized = preg_replace('/[^0-9]/', '', (string) $this->mobile);
            if (strlen($normalized) === 10 && str_starts_with($normalized, '9')) {
                $normalized = '0' . $normalized;
            }
            $this->merge(['mobile' => $normalized]);
        }
    }

    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        $userId = $this->route('user');

        return [
            'name' => ['required', 'string', 'min:3', 'max:190'],
            'email' => ['required', 'email', 'min:3', 'max:190', Rule::unique('users', 'email')->ignore($userId)],
            'username' => [
                'nullable',
                'string',
                'min:3',
                'max:30',
                'regex:/^[a-zA-Z0-9_\-\.]+$/',
                Rule::unique('users', 'username')->ignore($userId),
            ],
            'mobile' => [
                'nullable',
                'string',
                'regex:/^09\d{9}$/',
                Rule::unique('users', 'mobile')->ignore($userId),
            ],
            'status' => ['required', Rule::in(UserModel::$statuses)],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'max:100'],
            'role' => ['nullable', 'string', 'max:100'],
            'new_password' => ['nullable', 'string', 'min:8', 'max:72'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'profile-img' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'website' => ['nullable', 'string', 'max:255'],
            'telegram' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'نام',
            'email' => 'ایمیل',
            'username' => 'نام کاربری',
            'mobile' => 'موبایل',
            'status' => 'وضعیت',
            'roles' => 'نقش‌های کاربری',
            'role' => 'نقش کاربری',
            'new_password' => 'رمز عبور جدید',
            'profile-img' => 'عکس پروفایل',
            'avatar' => 'عکس پروفایل',
            'bio' => 'درباره کاربر',
            'website' => 'وب‌سایت',
            'telegram' => 'شناسه تلگرام',
        ];
    }
}
