<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Rules;

use Illuminate\Contracts\Validation\Rule;

class ValidUsername implements Rule
{
    public function passes($attribute, $value): bool
    {
        if (empty($value)) {
            return false;
        }

        $value = trim($value);

        if (strlen($value) < 3 || strlen($value) > 30) {
            return false;
        }

        if (!preg_match('/^[a-zA-Z0-9_]+$/', $value)) {
            return false;
        }

        if (str_starts_with($value, '_') || str_ends_with($value, '_')) {
            return false;
        }

        if (preg_match('/^\d+$/', $value)) {
            return false;
        }

        return true;
    }

    public function message(): string
    {
        return 'نام کاربری باید شامل حروف انگلیسی، اعداد و خط زیر باشد و بین 3 تا 30 کاراکتر باشد.';
    }
}
