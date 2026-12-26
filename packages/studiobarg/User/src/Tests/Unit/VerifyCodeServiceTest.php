<?php

declare(strict_types=1);

namespace Studiobarg\User\Tests\Unit;

use Studiobarg\User\Infrastructure\Services\VerifyCodeService;
use Tests\TestCase;

class VerifyCodeServiceTest extends TestCase
{
    public function test_generate_code_less_6_digit(): void
    {
        $code = VerifyCodeService::generate();
        $this->assertIsNumeric($code, 'Generate Code is Not Numeric');
        $this->assertLessThanOrEqual(999999, $code, "Generate Code is less than 999999");
        $this->assertGreaterThanOrEqual(100000, $code, "Generate Code is greater than or equal to 100000");
    }

    public function test_verify_code_can_store(): void
    {
        $code = VerifyCodeService::generate();
        VerifyCodeService::store('1', $code, 120);
        $this->assertTrue(VerifyCodeService::check('1', $code));
    }
}
