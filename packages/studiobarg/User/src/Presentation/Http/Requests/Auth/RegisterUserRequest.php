<?php

namespace Studiobarg\User\Presentation\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Studiobarg\User\Presentation\Http\Rules\ValidMobile;
use Studiobarg\User\Presentation\Http\Rules\ValidPassword;
use Studiobarg\User\Infrastructure\Persistence\Models\User;

class RegisterUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'mobile' => ['nullable', 'string', 'lowercase', 'min:9', 'max:14', 'unique:' . User::class, new ValidMobile()],
            'password' => ['required', 'confirmed', new ValidPassword()],
        ];
    }
}

