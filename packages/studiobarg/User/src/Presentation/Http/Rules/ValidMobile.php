<?php

namespace Studiobarg\User\Presentation\Http\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidMobile implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!preg_match('/^(09|9)\d{9}$/', $value)) {
            $fail(__('فیلد :attribute باید یک شماره موبایل معتبر با فرمت 09123456789 یا 9123456789 باشد.'));
        }
    }
}
