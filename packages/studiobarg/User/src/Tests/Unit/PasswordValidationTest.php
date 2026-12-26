<?php

declare(strict_types=1);

namespace Studiobarg\User\Tests\Unit;

use Exception;
use PHPUnit\Framework\TestCase;
use Studiobarg\User\Presentation\Http\Rules\ValidPassword;

class PasswordValidationTest extends TestCase
{
    public function test_valid_password_passes(): void
    {
        $rule = new ValidPassword();

        $this->assertNull(
            $rule->validate('password', 'Aa1@strong', function ($message) {
                $this->fail("Validation failed: $message");
            })
        );
    }

    public function test_password_too_short_fails(): void
    {
        $rule = new ValidPassword();

        $this->expectException(Exception::class);

        $rule->validate('password', 'Aa1@', function ($message) {
            throw new Exception($message);
        });
    }

    public function test_password_without_uppercase_fails(): void
    {
        $rule = new ValidPassword();

        $this->expectException(Exception::class);

        $rule->validate('password', 'aa1@strong', function ($message) {
            throw new Exception($message);
        });
    }

    public function test_password_without_lowercase_fails(): void
    {
        $rule = new ValidPassword();

        $this->expectException(Exception::class);

        $rule->validate('password', 'AA1@STRONG', function ($message) {
            throw new Exception($message);
        });
    }

    public function test_password_without_number_fails(): void
    {
        $rule = new ValidPassword();

        $this->expectException(Exception::class);

        $rule->validate('password', 'Aaa@strong', function ($message) {
            throw new Exception($message);
        });
    }

    public function test_password_without_special_character_fails(): void
    {
        $rule = new ValidPassword();

        $this->expectException(Exception::class);

        $rule->validate('password', 'Aa12strong', function ($message) {
            throw new Exception($message);
        });
    }
}
