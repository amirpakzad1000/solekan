<?php

declare(strict_types=1);

namespace Studiobarg\Form\Tests\Unit\Domain\Services;

use PHPUnit\Framework\TestCase;
use Studiobarg\Form\Domain\Services\FormConditionEvaluator;

class FormConditionEvaluatorTest extends TestCase
{
    private FormConditionEvaluator $evaluator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->evaluator = new FormConditionEvaluator();
    }

    /** visible_when all: request_type=buy => true; request_type=rent => false */
    public function test_visible_when_all_request_type_buy_returns_true(): void
    {
        $conditions = [
            'visible_when' => [
                'all' => [
                    ['field' => 'request_type', 'op' => '=', 'value' => 'buy'],
                ],
            ],
        ];
        $valuesBuy = ['request_type' => 'buy'];
        $valuesRent = ['request_type' => 'rent'];

        $this->assertTrue($this->evaluator->isVisible($conditions, $valuesBuy));
        $this->assertFalse($this->evaluator->isVisible($conditions, $valuesRent));
    }

    /** required_when all: request_type=buy => true; rent => false */
    public function test_required_when_all_request_type_buy_returns_true_rent_false(): void
    {
        $conditions = [
            'required_when' => [
                'all' => [
                    ['field' => 'request_type', 'op' => '=', 'value' => 'buy'],
                ],
            ],
        ];
        $valuesBuy = ['request_type' => 'buy'];
        $valuesRent = ['request_type' => 'rent'];

        $this->assertTrue($this->evaluator->isRequired($conditions, $valuesBuy));
        $this->assertFalse($this->evaluator->isRequired($conditions, $valuesRent));
    }

    /** visible_when any: request_type=buy or request_type=rent */
    public function test_visible_when_any_one_match_returns_true(): void
    {
        $conditions = [
            'visible_when' => [
                'any' => [
                    ['field' => 'request_type', 'op' => '=', 'value' => 'buy'],
                    ['field' => 'request_type', 'op' => '=', 'value' => 'rent'],
                ],
            ],
        ];
        $this->assertTrue($this->evaluator->isVisible($conditions, ['request_type' => 'buy']));
        $this->assertTrue($this->evaluator->isVisible($conditions, ['request_type' => 'rent']));
        $this->assertFalse($this->evaluator->isVisible($conditions, ['request_type' => 'partnership']));
    }

    /** op != */
    public function test_op_not_equals(): void
    {
        $conditions = [
            'visible_when' => [
                'all' => [
                    ['field' => 'request_type', 'op' => '!=', 'value' => 'buy'],
                ],
            ],
        ];
        $this->assertFalse($this->evaluator->isVisible($conditions, ['request_type' => 'buy']));
        $this->assertTrue($this->evaluator->isVisible($conditions, ['request_type' => 'rent']));
    }

    /** op in */
    public function test_op_in(): void
    {
        $conditions = [
            'visible_when' => [
                'all' => [
                    ['field' => 'request_type', 'op' => 'in', 'value' => ['buy', 'pre_sale']],
                ],
            ],
        ];
        $this->assertTrue($this->evaluator->isVisible($conditions, ['request_type' => 'buy']));
        $this->assertTrue($this->evaluator->isVisible($conditions, ['request_type' => 'pre_sale']));
        $this->assertFalse($this->evaluator->isVisible($conditions, ['request_type' => 'rent']));
    }

    /** op not_in */
    public function test_op_not_in(): void
    {
        $conditions = [
            'visible_when' => [
                'all' => [
                    ['field' => 'request_type', 'op' => 'not_in', 'value' => ['buy', 'rent']],
                ],
            ],
        ];
        $this->assertFalse($this->evaluator->isVisible($conditions, ['request_type' => 'buy']));
        $this->assertTrue($this->evaluator->isVisible($conditions, ['request_type' => 'partnership']));
    }

    /** op filled */
    public function test_op_filled(): void
    {
        $conditions = [
            'visible_when' => [
                'all' => [
                    ['field' => 'email', 'op' => 'filled'],
                ],
            ],
        ];
        $this->assertTrue($this->evaluator->isVisible($conditions, ['email' => 'a@b.co']));
        $this->assertFalse($this->evaluator->isVisible($conditions, ['email' => '']));
        $this->assertFalse($this->evaluator->isVisible($conditions, ['email' => null]));
        $this->assertFalse($this->evaluator->isVisible($conditions, []));
    }

    /** op empty */
    public function test_op_empty(): void
    {
        $conditions = [
            'visible_when' => [
                'all' => [
                    ['field' => 'email', 'op' => 'empty'],
                ],
            ],
        ];
        $this->assertTrue($this->evaluator->isVisible($conditions, ['email' => '']));
        $this->assertTrue($this->evaluator->isVisible($conditions, []));
        $this->assertFalse($this->evaluator->isVisible($conditions, ['email' => 'x']));
    }

    /** null / empty conditions => isVisible true, isRequired false */
    public function test_empty_conditions(): void
    {
        $this->assertTrue($this->evaluator->isVisible(null, []));
        $this->assertTrue($this->evaluator->isVisible([], []));
        $this->assertFalse($this->evaluator->isRequired(null, []));
        $this->assertFalse($this->evaluator->isRequired([], []));
    }

    /** malformed rule => fail-closed (false) */
    public function test_malformed_rule_returns_false(): void
    {
        $conditions = [
            'visible_when' => [
                'all' => [
                    'not_an_array',
                ],
            ],
        ];
        $this->assertFalse($this->evaluator->isVisible($conditions, []));

        $conditions2 = [
            'visible_when' => [
                'all' => [
                    ['missing_field' => 'x'],
                ],
            ],
        ];
        $this->assertFalse($this->evaluator->isVisible($conditions2, []));
    }

    /** unknown operator => false */
    public function test_unknown_operator_returns_false(): void
    {
        $conditions = [
            'visible_when' => [
                'all' => [
                    ['field' => 'x', 'op' => 'unknown_op', 'value' => '1'],
                ],
            ],
        ];
        $this->assertFalse($this->evaluator->isVisible($conditions, ['x' => '1']));
    }

    /** context fallback when field not in values */
    public function test_context_fallback(): void
    {
        $conditions = [
            'visible_when' => [
                'all' => [
                    ['field' => 'role', 'op' => '=', 'value' => 'admin'],
                ],
            ],
        ];
        $this->assertTrue($this->evaluator->isVisible($conditions, [], ['role' => 'admin']));
        $this->assertFalse($this->evaluator->isVisible($conditions, [], ['role' => 'user']));
    }
}

