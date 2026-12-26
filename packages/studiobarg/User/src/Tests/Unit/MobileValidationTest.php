<?php

declare(strict_types=1);

namespace Studiobarg\User\Tests\Unit;

use Exception;
use PHPUnit\Framework\TestCase;
use Studiobarg\User\Presentation\Http\Rules\ValidMobile;

class MobileValidationTest extends TestCase
{
    public function test_valid_mobile_number_passes(): void
    {
        $rule = new ValidMobile();

        $this->assertNull(
            $rule->validate('mobile', '9123456789', function ($message) {
                $this->fail("Validation failed: $message");
            })
        );
    }

    public function test_invalid_mobile_number_fails(): void
    {
        $rule = new ValidMobile();

        $this->expectException(Exception::class);

        $rule->validate('mobile', '8123456789', function ($message) {
            throw new Exception($message);
        });
    }

    public function test_too_short_mobile_number_fails(): void
    {
        $rule = new ValidMobile();

        $this->expectException(Exception::class);

        $rule->validate('mobile', '91234', function ($message) {
            throw new Exception($message);
        });
    }

    public function test_mobile_number_with_letters_fails(): void
    {
        $rule = new ValidMobile();

        $this->expectException(Exception::class);

        $rule->validate('mobile', '91a3456789', function ($message) {
            throw new Exception($message);
        });
    }
}
