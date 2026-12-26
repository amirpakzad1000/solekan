<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Studiobarg\User\Presentation\Http\Rules\ValidPassword;

class ProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        $rules = [
            'name'     => 'required|min:3|max:190',
            'email'    => 'required|email|min:3|max:190|unique:users,email,' . auth()->id(),
            'username' => 'required|min:3|max:190|unique:users,username,' . auth()->id(),
            'mobile'   => 'nullable|unique:users,mobile,' . auth()->id(),
            'password' => ['nullable', new ValidPassword()],
        ];

        $user = auth()->user();
        $superAdminPermission = (string) config('user.permissions.super_admin', 'super admin');

        if ($user && method_exists($user, 'hasPermissionTo')) {
            try {
                if ($user->hasPermissionTo($superAdminPermission)) {
                    $rules += [
                        'headline' => 'nullable|min:3|max:60',
                        'bio'      => 'nullable|string|max:1000',
                    ];
                }
            } catch (\Throwable) {
                // Ignore if permission record is not seeded
            }
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'username' => 'نام کاربری',
            'headline' => 'عنوان',
            'bio'      => 'بیو',
            'password' => 'رمز عبور جدید',
            'mobile'   => 'موبایل',
        ];
    }
}
