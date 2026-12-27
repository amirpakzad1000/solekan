<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Presentation\Http\Requests;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class ValidSettingJson implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_array($value) || is_bool($value) || is_int($value) || is_float($value)) {
            return;
        }
        if (is_string($value)) {
            json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return;
            }
        }

        $fail('The :attribute must contain valid JSON.');
    }
}
