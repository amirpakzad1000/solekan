<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;
use Studiobarg\User\Infrastructure\Persistence\Models\User;

/**
 * Login With Username/Email/Mobile Request
 */
class LoginWithUsernameEmailMobileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'identifier.required' => 'لطفاً ایمیل، شماره موبایل یا نام کاربری خود را وارد کنید.',
            'password.required' => 'لطفاً رمز عبور خود را وارد کنید.',
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $identifier = $this->input('identifier');
            
            Log::info('LoginWithUsernameEmailMobileRequest: Validation started', [
                'identifier' => $identifier,
                'has_password' => !empty($this->input('password')),
                'errors_count' => $validator->errors()->count(),
            ]);
            
            if ($identifier) {
                // Try to find user by identifier
                $user = User::byEmailOrMobileOrUsername($identifier)->first();
                
                if (!$user) {
                    Log::warning('LoginWithUsernameEmailMobileRequest: User not found', [
                        'identifier' => $identifier,
                    ]);
                    $validator->errors()->add('identifier', 'کاربری با این مشخصات یافت نشد.');
                } elseif (!$user->isActive()) {
                    Log::warning('LoginWithUsernameEmailMobileRequest: User inactive', [
                        'user_id' => $user->id,
                        'identifier' => $identifier,
                    ]);
                    $validator->errors()->add('identifier', 'حساب کاربری شما غیرفعال است.');
                } else {
                    Log::info('LoginWithUsernameEmailMobileRequest: User found and active', [
                        'user_id' => $user->id,
                        'identifier' => $identifier,
                    ]);
                }
            }
            
            Log::info('LoginWithUsernameEmailMobileRequest: Validation completed', [
                'errors_count' => $validator->errors()->count(),
                'errors' => $validator->errors()->all(),
            ]);
        });
    }

    /**
     * Prepare the data for validation.
     * Accept legacy 'email' key (used by tests) and 'login' key (used by forms) and map to 'identifier'.
     */
    protected function prepareForValidation(): void
    {
        if (!$this->has('identifier')) {
            if ($this->has('login')) {
                $this->merge(['identifier' => $this->input('login')]);
            } elseif ($this->has('email')) {
                $this->merge(['identifier' => $this->input('email')]);
            }
        }
        
        // Handle remember checkbox - convert string 'on' to boolean
        if ($this->has('remember')) {
            $rememberValue = $this->input('remember');
            if ($rememberValue === 'on' || $rememberValue === '1' || $rememberValue === 1) {
                $this->merge(['remember' => true]);
            } elseif ($rememberValue === null || $rememberValue === '' || $rememberValue === '0' || $rememberValue === 0) {
                $this->merge(['remember' => false]);
            }
        }
    }
}

