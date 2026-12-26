<?php

namespace Studiobarg\User\Presentation\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string'], // ورودی می‌تواند ایمیل یا شماره موبایل باشد
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @param string $guard The authentication guard to use (default: 'web')
     * @throws \Illuminate\Validation\ValidationException
     */
    public function authenticate(string $guard = 'web'): void
    {
        $this->ensureIsNotRateLimited();

        $login = $this->input('login');
        $password = $this->input('password');
        $remember = $this->boolean('remember');

        // تشخیص نوع ورودی: ایمیل، موبایل یا نام کاربری
        $loginField = $this->detectLoginField($login);

        // تلاش برای ورود با guard مشخص شده
        $authenticated = Auth::guard($guard)->attempt(
            [$loginField => $login, 'password' => $password], 
            $remember
        );

        // اگر با فیلد اصلی موفق نشد، سایر فیلدها را امتحان کن
        if (!$authenticated) {
            $authenticated = $this->tryAlternativeFields($guard, $login, $password, $remember, $loginField);
        }

        if (!$authenticated) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'login' => __('auth.failed'), // پیام خطای پیش‌فرض
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Detect the login field type based on input format.
     */
    private function detectLoginField(string $login): string
    {
        // اگر فرمت ایمیل است
        if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
            return 'email';
        }

        // اگر با 09 شروع می‌شود و 11 رقم است - موبایل
        if (preg_match('/^09[0-9]{9}$/', $login)) {
            return 'mobile';
        }

        // در غیر این صورت - نام کاربری
        return 'username';
    }

    /**
     * Try alternative login fields if primary field fails.
     */
    private function tryAlternativeFields(string $guard, string $login, string $password, bool $remember, string $primaryField): bool
    {
        $fieldsToTry = ['email', 'mobile', 'username'];
        
        foreach ($fieldsToTry as $field) {
            if ($field === $primaryField) {
                continue; // این فیلد قبلاً امتحان شده
            }

            if (Auth::guard($guard)->attempt([$field => $login, 'password' => $password], $remember)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('login')).'|'.$this->ip());
    }
}

