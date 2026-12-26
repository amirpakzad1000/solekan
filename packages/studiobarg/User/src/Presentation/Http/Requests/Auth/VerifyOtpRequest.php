<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Studiobarg\User\Infrastructure\Services\OtpService;

/**
 * Verify OTP Request
 */
class VerifyOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'otp' => explode('|', OtpService::getValidationRule()),
            'mobile' => ['sometimes', 'string', 'regex:/^09\d{9}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'otp.required' => 'کد تایید الزامی است.',
            'otp.numeric' => 'کد تایید باید عدد باشد.',
            'otp.digits' => 'کد تایید باید 6 رقم باشد.',
            'mobile.regex' => 'فرمت شماره موبایل صحیح نیست.',
        ];
    }
}

