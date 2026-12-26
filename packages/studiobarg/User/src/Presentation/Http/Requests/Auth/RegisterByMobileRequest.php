<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Studiobarg\User\Infrastructure\Services\OtpService;

/**
 * Register By Mobile Request
 */
class RegisterByMobileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mobile' => ['required', 'string', 'regex:/^09\d{9}$/'],
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'otp' => explode('|', OtpService::getValidationRule()),
        ];
    }

    public function messages(): array
    {
        return [
            'mobile.required' => 'شماره موبایل الزامی است.',
            'mobile.regex' => 'فرمت شماره موبایل صحیح نیست.',
            'name.required' => 'نام الزامی است.',
            'name.min' => 'نام باید حداقل 2 کاراکتر باشد.',
            'otp.required' => 'کد تایید الزامی است.',
            'otp.digits' => 'کد تایید باید 6 رقم باشد.',
        ];
    }
}

