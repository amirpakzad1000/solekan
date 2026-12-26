<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Studiobarg\User\Presentation\Http\Rules\ValidMobile;
use Studiobarg\User\Presentation\Http\Rules\ValidPassword;
use Studiobarg\User\Infrastructure\Persistence\Models\User;

/**
 * Form Request: Register User (API V1)
 */
final class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'mobile' => ['nullable', 'string', 'min:9', 'max:14', 'unique:'.User::class, new ValidMobile()],
            'username' => ['nullable', 'string', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', new ValidPassword()],
        ];
    }
}

