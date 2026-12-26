<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Tests\Unit\Presentation\Validation;

use Illuminate\Support\Facades\Validator;
use Studiobarg\Seo\Presentation\Validation\SeoUiRules;
use Tests\TestCase;

final class SeoUiRulesTest extends TestCase
{
    public function test_it_allows_only_expected_robots_values(): void
    {
        $rules = SeoUiRules::rules();

        $this->assertArrayHasKey('seo_robots', $rules);

        $validatorValid = Validator::make(
            ['seo_robots' => 'index,follow'],
            ['seo_robots' => $rules['seo_robots']]
        );
        $this->assertTrue($validatorValid->passes());

        $validatorInvalid = Validator::make(
            ['seo_robots' => 'invalid_robots'],
            ['seo_robots' => $rules['seo_robots']]
        );
        $this->assertTrue($validatorInvalid->fails());
    }
}


