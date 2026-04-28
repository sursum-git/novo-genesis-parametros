<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Condition;
use App\Entity\Parameter;
use App\Entity\ResultField;
use App\Entity\ValueValidationRule;
use App\Enum\ComparisonOperator;
use App\Enum\ConditionFieldType;
use App\Exception\BusinessRuleViolationException;
use App\Repository\ValueValidationRuleRepository;
use App\Validation\ValueValidationRuleMessages;

final class CrossFieldValidationService
{
    public function __construct(
        private readonly ValueValidationRuleRepository $valueValidationRuleRepository,
    ) {
    }

    /**
     * @param array<int, Condition> $conditionsById
     * @param array<int, ResultField> $resultFieldsById
     * @param array<int, array{value:mixed}> $conditionValuesById
     * @param array<int, array{value:mixed}> $resultValuesById
     */
    public function validate(
        Parameter $parameter,
        array $conditionsById,
        array $resultFieldsById,
        array $conditionValuesById,
        array $resultValuesById,
    ): void {
        foreach ($this->valueValidationRuleRepository->findActiveByParameter($parameter) as $rule) {
            if (!$this->criteriaMatches($rule, $conditionsById, $resultFieldsById, $conditionValuesById, $resultValuesById)) {
                continue;
            }

            $target = $this->resolveTarget($rule, $conditionsById, $resultFieldsById);
            if (null === $target) {
                continue;
            }

            $targetValue = $this->readValue($rule->getTargetType(), $target['id'], $conditionValuesById, $resultValuesById);
            if ($this->isBlank($targetValue)) {
                continue;
            }

            if (!$this->targetValueIsAllowed($target['fieldType'], $targetValue, $rule->getAllowedValues())) {
                throw new BusinessRuleViolationException($rule->getMessage() ?: sprintf(
                    ValueValidationRuleMessages::CROSS_VALUE_NOT_ALLOWED,
                    $target['name'],
                    $rule->getName()
                ));
            }
        }
    }

    /**
     * @param array<int, Condition> $conditionsById
     * @param array<int, ResultField> $resultFieldsById
     * @param array<int, array{value:mixed}> $conditionValuesById
     * @param array<int, array{value:mixed}> $resultValuesById
     */
    private function criteriaMatches(
        ValueValidationRule $rule,
        array $conditionsById,
        array $resultFieldsById,
        array $conditionValuesById,
        array $resultValuesById,
    ): bool {
        foreach ($rule->getCriteria() as $index => $criterion) {
            if (!is_array($criterion)) {
                throw new BusinessRuleViolationException(sprintf(ValueValidationRuleMessages::CROSS_CRITERION_INVALID, $index + 1, $rule->getName()));
            }

            $sourceType = (string) ($criterion['sourceType'] ?? '');
            $sourceId = (int) ($criterion['sourceId'] ?? 0);
            $source = $this->resolveSource($rule, $sourceType, $sourceId, $conditionsById, $resultFieldsById, $index);
            $actual = $this->readValue($sourceType, $sourceId, $conditionValuesById, $resultValuesById);

            if ($this->isBlank($actual)) {
                return false;
            }

            if (!$this->compare($source['fieldType'], $actual, (string) ($criterion['operator'] ?? 'equals'), $criterion['value'] ?? null)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<int, Condition> $conditionsById
     * @param array<int, ResultField> $resultFieldsById
     * @return array{id:int, name:string, fieldType:ConditionFieldType}
     */
    private function resolveSource(ValueValidationRule $rule, string $sourceType, int $sourceId, array $conditionsById, array $resultFieldsById, int $index): array
    {
        $source = match ($sourceType) {
            ValueValidationRule::TARGET_CONDITION => $conditionsById[$sourceId] ?? null,
            ValueValidationRule::TARGET_RESULT => $resultFieldsById[$sourceId] ?? null,
            default => null,
        };

        if ($source instanceof Condition || $source instanceof ResultField) {
            return [
                'id' => $sourceId,
                'name' => $source->getName(),
                'fieldType' => $source->getFieldType(),
            ];
        }

        throw new BusinessRuleViolationException(sprintf(ValueValidationRuleMessages::CROSS_CRITERION_FIELD_NOT_FOUND, $index + 1, $rule->getName()));
    }

    /**
     * @param array<int, Condition> $conditionsById
     * @param array<int, ResultField> $resultFieldsById
     * @return array{id:int, name:string, fieldType:ConditionFieldType}|null
     */
    private function resolveTarget(ValueValidationRule $rule, array $conditionsById, array $resultFieldsById): ?array
    {
        if (ValueValidationRule::TARGET_CONDITION === $rule->getTargetType()) {
            $target = $rule->getTargetCondition();
            if (!$target instanceof Condition) {
                return null;
            }

            return [
                'id' => (int) $target->getId(),
                'name' => $target->getName(),
                'fieldType' => $target->getFieldType(),
            ];
        }

        $target = $rule->getTargetResultField();
        if (!$target instanceof ResultField) {
            return null;
        }

        return [
            'id' => (int) $target->getId(),
            'name' => $target->getName(),
            'fieldType' => $target->getFieldType(),
        ];
    }

    /**
     * @param array<int, array{value:mixed}> $conditionValuesById
     * @param array<int, array{value:mixed}> $resultValuesById
     */
    private function readValue(string $sourceType, int $sourceId, array $conditionValuesById, array $resultValuesById): mixed
    {
        return match ($sourceType) {
            ValueValidationRule::TARGET_CONDITION => $conditionValuesById[$sourceId]['value'] ?? null,
            ValueValidationRule::TARGET_RESULT => $resultValuesById[$sourceId]['value'] ?? null,
            default => null,
        };
    }

    private function compare(ConditionFieldType $fieldType, mixed $actual, string $operator, mixed $expected): bool
    {
        try {
            $comparison = ComparisonOperator::from($operator);
        } catch (\ValueError $exception) {
            throw new BusinessRuleViolationException(ValueValidationRuleMessages::CROSS_OPERATOR_INVALID, previous: $exception);
        }

        if (is_array($actual)) {
            $actualValues = array_values($actual);
            $expectedValues = $this->normalizeAllowedValues($fieldType, is_array($expected) ? $expected : [$expected]);

            return match ($comparison) {
                ComparisonOperator::Equals => $this->hasSameValueSet($actualValues, $expectedValues),
                ComparisonOperator::NotEquals => !$this->hasSameValueSet($actualValues, $expectedValues),
                ComparisonOperator::Contains => $this->containsAllValues($actualValues, $expectedValues),
                ComparisonOperator::InSet => $this->containsAllValues($expectedValues, $actualValues),
                default => false,
            };
        }

        $normalizedExpected = $this->normalizeValue($fieldType, $expected);

        return match ($comparison) {
            ComparisonOperator::Equals => $actual === $normalizedExpected,
            ComparisonOperator::NotEquals => $actual !== $normalizedExpected,
            ComparisonOperator::GreaterThan => $actual > $normalizedExpected,
            ComparisonOperator::GreaterOrEqual => $actual >= $normalizedExpected,
            ComparisonOperator::LessThan => $actual < $normalizedExpected,
            ComparisonOperator::LessOrEqual => $actual <= $normalizedExpected,
            ComparisonOperator::Contains => str_contains(mb_strtolower((string) $actual), mb_strtolower((string) $normalizedExpected)),
            ComparisonOperator::InSet => in_array($actual, $this->normalizeAllowedValues($fieldType, is_array($expected) ? $expected : explode(',', (string) $expected)), true),
            ComparisonOperator::IsTrue => $actual === true,
            ComparisonOperator::IsFalse => $actual === false,
        };
    }

    /**
     * @param array<int, mixed> $allowedValues
     */
    private function targetValueIsAllowed(ConditionFieldType $fieldType, mixed $targetValue, array $allowedValues): bool
    {
        $normalizedAllowedValues = $this->normalizeAllowedValues($fieldType, $allowedValues);
        $targetValues = is_array($targetValue) ? array_values($targetValue) : [$targetValue];

        foreach ($targetValues as $value) {
            if (!in_array($value, $normalizedAllowedValues, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<int, mixed> $values
     * @return array<int, mixed>
     */
    private function normalizeAllowedValues(ConditionFieldType $fieldType, array $values): array
    {
        return array_values(array_filter(
            array_map(fn (mixed $value): mixed => $this->normalizeValue($fieldType, $value), $values),
            static fn (mixed $value): bool => null !== $value && '' !== $value
        ));
    }

    private function normalizeValue(ConditionFieldType $fieldType, mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        return match ($fieldType) {
            ConditionFieldType::Number => (float) $value,
            ConditionFieldType::Boolean => filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? false,
            ConditionFieldType::Date => (new \DateTimeImmutable((string) $value))->format('Y-m-d'),
            ConditionFieldType::Parameter => (int) $value,
            default => trim((string) $value),
        };
    }

    /**
     * @param array<int, mixed> $left
     * @param array<int, mixed> $right
     */
    private function hasSameValueSet(array $left, array $right): bool
    {
        if (count($left) !== count($right)) {
            return false;
        }

        return $this->containsAllValues($left, $right) && $this->containsAllValues($right, $left);
    }

    /**
     * @param array<int, mixed> $haystack
     * @param array<int, mixed> $needles
     */
    private function containsAllValues(array $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (!in_array($needle, $haystack, true)) {
                return false;
            }
        }

        return true;
    }

    private function isBlank(mixed $value): bool
    {
        return null === $value || (is_string($value) && '' === trim($value)) || (is_array($value) && [] === $value);
    }
}
