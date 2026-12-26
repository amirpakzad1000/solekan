<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Studiobarg\User\Infrastructure\Services\OtpService;

/**
 * Reset Password With OTP Request
 */
class ResetPasswordWithOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (!$this->has('mobile') && session('reset_mobile')) {
            $this->merge(['mobile' => session('reset_mobile')]);
        }
    }

    public function rules(): array
    {
        $rules = [
            'otp' => explode('|', OtpService::getValidationRule()),
            'password' => [
                'required',
                'string',
                'max:72',
                'confirmed',
                Password::min(8)->mixedCase()->numbers()->symbols(),
            ],
        ];
        
        // Mobile is only required if not already in session or request
        if (!session('reset_mobile') && !session('reset_email') && !$this->has('mobile')) {
            $rules['mobile'] = ['required', 'string', 'regex:/^09\d{9}$/'];
        } else {
            $rules['mobile'] = ['nullable', 'string'];
        }
        
        return $rules;
    }

    public function messages(): array
    {
        return [
            'mobile.required' => 'شماره موبایل الزامی است.',
            'mobile.regex' => 'فرمت شماره موبایل صحیح نیست.',
            'otp.required' => 'کد تایید الزامی است.',
            'otp.digits' => 'کد تایید باید 6 رقم باشد.',
            'password.required' => 'رمز عبور جدید الزامی است.',
            'password.confirmed' => 'تکرار رمز عبور مطابقت ندارد.',
            'password.min' => 'رمز عبور باید حداقل 8 کاراکتر باشد.',
        ];
    }
}

