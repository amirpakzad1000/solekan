<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Send OTP For Password Reset Request
 */
class SendOtpForPasswordResetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (!$this->has('method')) {
            $this->merge([
                'method' => $this->has('email') ? 'email' : 'sms',
            ]);
        }
    }

    public function rules(): array
    {
        $method = $this->input('method', 'sms'); // 'sms' or 'email'

        if ($method === 'email') {
            return [
                'email' => ['required', 'email'],
                'method' => ['sometimes', 'nullable', 'in:sms,email'],
            ];
        }

        return [
            'mobile' => ['required', 'string', 'regex:/^09\d{9}$/'],
            'method' => ['sometimes', 'nullable', 'in:sms,email'],
        ];
    }

    public function messages(): array
    {
        return [
            'mobile.required' => 'شماره موبایل الزامی است.',
            'mobile.regex' => 'فرمت شماره موبایل صحیح نیست. (مثال: 09123456789)',
            'email.required' => 'ایمیل الزامی است.',
            'email.email' => 'فرمت ایمیل صحیح نیست.',
            'method.required' => 'روش ارسال کد الزامی است.',
            'method.in' => 'روش ارسال کد باید SMS یا Email باشد.',
        ];
    }
}

