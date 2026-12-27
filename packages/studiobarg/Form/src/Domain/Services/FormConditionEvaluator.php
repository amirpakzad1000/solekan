<?php

declare(strict_types=1);

namespace Studiobarg\Form\Domain\Services;

/**
 * Evaluates form field conditions (visible_when, required_when) against submitted values.
 * Fail-closed: malformed clauses return false. No exceptions thrown.
 * Pure Domain Service: business logic governing dynamic field display and requirements.
 */
final class FormConditionEvaluator
{
    private const OP_EQUALS = '=';
    private const OP_NOT_EQUALS = '!=';
    private const OP_IN = 'in';
    private const OP_NOT_IN = 'not_in';
    private const OP_FILLED = 'filled';
    private const OP_EMPTY = 'empty';

    /**
     * Whether the field should be visible given its conditions and current values.
     * Null/empty conditions => true. Missing visible_when => true.
     */
    public function isVisible(?array $fieldConditions, array $values, array $context = []): bool
    {
        if ($fieldConditions === null || $fieldConditions === []) {
            return true;
        }
        if (! isset($fieldConditions['visible_when']) || $fieldConditions['visible_when'] === []) {
            return true;
        }
        return $this->evaluateClause($fieldConditions['visible_when'], $values, $context);
    }

    /**
     * Whether the field should be required given its conditions and current values.
     * Null/empty conditions => false. Missing required_when => false.
     */
    public function isRequired(?array $fieldConditions, array $values, array $context = []): bool
    {
        if ($fieldConditions === null || $fieldConditions === []) {
            return false;
        }
        if (! isset($fieldConditions['required_when']) || $fieldConditions['required_when'] === []) {
            return false;
        }
        return $this->evaluateClause($fieldConditions['required_when'], $values, $context);
    }

    /**
     * Evaluates a single clause: { "all": [ rules ] } or { "any": [ rules ] }.
     * Malformed clause => false (fail closed). Does not throw.
     */
    public function evaluateClause(?array $clause, array $values, array $context = []): bool
    {
        if ($clause === null || $clause === []) {
            return false;
        }

        if (isset($clause['all']) && is_array($clause['all'])) {
            foreach ($clause['all'] as $rule) {
                if (! $this->evaluateRule($rule, $values, $context)) {
                    return false;
                }
            }
            return true;
        }

        if (isset($clause['any']) && is_array($clause['any'])) {
            foreach ($clause['any'] as $rule) {
                if ($this->evaluateRule($rule, $values, $context)) {
                    return true;
                }
            }
            return false;
        }

        return false;
    }

    /**
     * Evaluates a single rule: { "field": "name", "op": "=", "value": "x" }.
     * Malformed rule => false.
     */
    private function evaluateRule(mixed $rule, array $values, array $context): bool
    {
        if (! is_array($rule) || empty($rule)) {
            return false;
        }
        $field = $rule['field'] ?? null;
        $op = $rule['op'] ?? null;
        if ($field === null || $field === '' || $op === null || $op === '') {
            return false;
        }

        $fieldValue = array_key_exists($field, $values) ? $values[$field] : ($context[$field] ?? null);
        $compareValue = $rule['value'] ?? null;

        return match ($op) {
            self::OP_EQUALS => $this->opEquals($fieldValue, $compareValue),
            self::OP_NOT_EQUALS => $this->opNotEquals($fieldValue, $compareValue),
            self::OP_IN => $this->opIn($fieldValue, $compareValue),
            self::OP_NOT_IN => $this->opNotIn($fieldValue, $compareValue),
            self::OP_FILLED => $this->opFilled($fieldValue),
            self::OP_EMPTY => $this->opEmpty($fieldValue),
            default => false,
        };
    }

    private function opEquals(mixed $fieldValue, mixed $compareValue): bool
    {
        if (is_array($fieldValue)) {
            return in_array($compareValue, $fieldValue, false);
        }
        return (string) $fieldValue === (string) $compareValue;
    }

    private function opNotEquals(mixed $fieldValue, mixed $compareValue): bool
    {
        return ! $this->opEquals($fieldValue, $compareValue);
    }

    private function opIn(mixed $fieldValue, mixed $compareValue): bool
    {
        if (! is_array($compareValue)) {
            return false;
        }
        if (is_array($fieldValue)) {
            foreach ($fieldValue as $v) {
                if (in_array($v, $compareValue, false)) {
                    return true;
                }
            }
            return false;
        }
        return in_array($fieldValue, $compareValue, false);
    }

    private function opNotIn(mixed $fieldValue, mixed $compareValue): bool
    {
        return ! $this->opIn($fieldValue, $compareValue);
    }

    private function opFilled(mixed $fieldValue): bool
    {
        if ($fieldValue === null) {
            return false;
        }
        if ($fieldValue === '') {
            return false;
        }
        if (is_array($fieldValue) && $fieldValue === []) {
            return false;
        }
        return true;
    }

    private function opEmpty(mixed $fieldValue): bool
    {
        return ! $this->opFilled($fieldValue);
    }
}

