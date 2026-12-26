<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Studiobarg\User\Presentation\Http\Rules\ValidUsername;

/**
 * Register By Username Request
 */
class RegisterByUsernameRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'min:3', 'max:30', 'unique:users', new ValidUsername()],
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ];
    }

    public function messages(): array
    {
        return [
            'username.required' => 'نام کاربری الزامی است.',
            'username.min' => 'نام کاربری باید حداقل 3 کاراکتر باشد.',
            'username.max' => 'نام کاربری نمی‌تواند بیشتر از 30 کاراکتر باشد.',
            'username.unique' => 'این نام کاربری قبلاً ثبت شده است.',
            'name.required' => 'نام الزامی است.',
            'name.min' => 'نام باید حداقل 2 کاراکتر باشد.',
            'password.required' => 'رمز عبور الزامی است.',
            'password.confirmed' => 'تکرار رمز عبور مطابقت ندارد.',
            'password.min' => 'رمز عبور باید حداقل 8 کاراکتر باشد.',
        ];
    }
}

