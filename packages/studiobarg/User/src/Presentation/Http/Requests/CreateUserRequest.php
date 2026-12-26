<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;

final class CreateUserRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'min:3', 'max:190'],
            'email' => ['required', 'email', 'min:3', 'max:190', 'unique:users,email'],
            'username' => ['nullable', 'string', 'min:3', 'max:30', 'unique:users,username'],
            'mobile' => ['nullable', 'string', 'regex:/^09\d{9}$/', 'unique:users,mobile'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'status' => ['required', Rule::in(UserModel::$statuses)],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'max:100'],
            'role' => ['nullable', 'string', 'max:100'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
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
            'password' => 'رمز عبور',
            'status' => 'وضعیت',
            'roles' => 'نقش‌های کاربری',
            'role' => 'نقش کاربری',
            'avatar' => 'عکس پروفایل',
            'bio' => 'درباره کاربر',
        ];
    }
}
