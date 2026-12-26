<?php

namespace Studiobarg\User\Presentation\Http\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidPassword implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!preg_match('/^(?=.*?[A-Z])(?=.*?[a-z])(?=.*?[0-9])(?=.*?[#?!@$ %^&*-]).{8,}$/', $value)) {
            $fail(__('رمز عبور باید حداقل ۸ کاراکتر داشته باشد و شامل حروف بزرگ، حروف کوچک، اعداد و نمادهای خاص باشد..'));
        }
    }
}
