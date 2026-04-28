<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Condition;
use App\Entity\DecisionRule;
use App\Entity\OptionList;
use App\Entity\OptionListItem;
use App\Entity\Outcome;
use App\Entity\Parameter;
use App\Entity\ResultField;
use App\Enum\ComparisonOperator;
use App\Enum\ConditionFieldType;
use App\Exception\BusinessRuleViolationException;
use App\Model\DecisionMatch;
use App\Repository\ConditionRepository;
use App\Repository\DecisionRuleRepository;
use App\Repository\ParameterRepository;
use App\Repository\ResultFieldRepository;
use App\Validation\RuleEvaluationMessages;
use App\Validation\ValidationMessages;

class RuleEvaluationService
{
    public function __construct(
        private readonly ParameterRepository $parameterRepository,
        private readonly ConditionRepository $conditionRepository,
        private readonly ResultFieldRepository $resultFieldRepository,
        private readonly DecisionRuleRepository $decisionRuleRepository,
        private readonly ?CrossFieldValidationService $crossFieldValidationService = null,
    ) {
    }

    public function resolve(int $parameterId, array $values): DecisionMatch
    {
        $parameter = $this->parameterRepository->find($parameterId);
        if (!$parameter instanceof Parameter) {
            throw new BusinessRuleViolationException(ValidationMessages::PARAMETER_NOT_FOUND);
        }

        $conditions = $this->conditionRepository->findByParameter($parameter);
        $moment = new \DateTimeImmutable();
        $resultFields = $this->resultFieldRepository->findByParameter($parameter);

        $conditionsById = [];
        foreach ($conditions as $condition) {
            $conditionsById[(int) $condition->getId()] = $condition;
        }

        $resultFieldsById = [];
        foreach ($resultFields as $resultField) {
            $resultFieldsById[(int) $resultField->getId()] = $resultField;
        }

        $normalizedValues = [];
        foreach ($values as $entry) {
            $conditionId = (int) ($entry['conditionId'] ?? 0);
            $condition = $conditionsById[$conditionId] ?? null;

            if (!$condition instanceof Condition) {
                throw new BusinessRuleViolationException(RuleEvaluationMessages::CONDITION_NOT_FOUND);
            }

            $normalizedValue = $this->normalizeTypedValue($condition->getFieldType(), $condition->getName(), $entry['value'] ?? null);
            $this->assertReferencedRuleValueIsValid($condition, $normalizedValue);

            $normalizedValues[$conditionId] = [
                'conditionId' => $conditionId,
                'conditionName' => $condition->getName(),
                'value' => $normalizedValue,
            ];
        }

        foreach ($conditions as $condition) {
            $conditionId = (int) $condition->getId();
            if ($condition->isRequired() && (!array_key_exists($conditionId, $normalizedValues) || $this->isEmptyNormalizedValue($normalizedValues[$conditionId]['value'] ?? null))) {
                throw new BusinessRuleViolationException(sprintf(RuleEvaluationMessages::REQUIRED_CONDITION_MISSING, $condition->getName()));
            }
        }

        $this->assertDependentConditionValues($conditions, $normalizedValues);
        $this->assertCrossFieldValidation($parameter, $conditionsById, $resultFieldsById, $normalizedValues, []);

        if (!$this->hasArrayNormalizedValue($normalizedValues)) {
            $rule = $this->decisionRuleRepository->findFirstMatchingActiveByParameterAt($parameter, $moment, $conditionsById, $normalizedValues);
            if ($rule instanceof DecisionRule) {
                return $this->buildMatch($parameter, $rule, $conditionsById, $resultFieldsById, $normalizedValues);
            }
        }

        $rules = $this->decisionRuleRepository->findActiveByParameterAt($parameter, $moment);
        foreach ($rules as $rule) {
            if ($this->matches($rule, $conditionsById, $normalizedValues)) {
                return $this->buildMatch($parameter, $rule, $conditionsById, $resultFieldsById, $normalizedValues);
            }
        }

        return new DecisionMatch(false, null, null, array_values($normalizedValues), [], RuleEvaluationMessages::NO_RULE_MATCH);
    }

    /**
     * @param array<int, ResultField> $resultFieldsById
     * @param array<int, array{conditionId:int, conditionName:string, value:mixed}> $normalizedValues
     */
    private function buildMatch(Parameter $parameter, DecisionRule $rule, array $conditionsById, array $resultFieldsById, array $normalizedValues): DecisionMatch
    {
        $outcome = $rule->getOutcome();
        $outputValues = $outcome instanceof Outcome ? $this->buildOutputValues($outcome, $resultFieldsById) : [];
        $this->assertCrossFieldValidation($parameter, $conditionsById, $resultFieldsById, $normalizedValues, $outputValues);

        return new DecisionMatch(
            true,
            $rule,
            $outcome,
            array_values($normalizedValues),
            $outputValues,
            sprintf(RuleEvaluationMessages::RULE_MATCHED, $rule->getName(), $outcome?->getName() ?? 'sem nome')
        );
    }

    /**
     * @param array<int, Condition> $conditionsById
     * @param array<int, array{conditionId:int, conditionName:string, value:mixed}> $normalizedValues
     */
    private function matches(DecisionRule $rule, array $conditionsById, array $normalizedValues): bool
    {
        $matchedConditionIds = [];

        foreach ($rule->getClauses() as $clause) {
            $conditionId = (int) ($clause['conditionId'] ?? 0);
            $condition = $conditionsById[$conditionId] ?? null;
            $actual = $normalizedValues[$conditionId]['value'] ?? null;

            if (!$condition instanceof Condition || !$this->compare($condition, $actual, $clause['operator'] ?? 'equals', $clause['comparisonValue'] ?? null)) {
                return false;
            }

            $matchedConditionIds[$conditionId] = true;
        }

        return count($matchedConditionIds) === $rule->getSpecificConditionCount();
    }

    private function compare(Condition $condition, mixed $actual, string $operator, mixed $expected): bool
    {
        if ($actual === null) {
            return false;
        }

        try {
            $comparison = ComparisonOperator::from($operator);
        } catch (\ValueError $exception) {
            throw new BusinessRuleViolationException(sprintf(RuleEvaluationMessages::CONDITION_OPERATOR_INVALID, $condition->getName()), previous: $exception);
        }

        $normalizedExpected = $this->normalizeTypedValue($condition->getFieldType(), $condition->getName(), $expected);

        if (is_array($actual) || is_array($normalizedExpected)) {
            $actualValues = is_array($actual) ? array_values($actual) : [$actual];
            $expectedValues = is_array($normalizedExpected) ? array_values($normalizedExpected) : [$normalizedExpected];

            return match ($comparison) {
                ComparisonOperator::Equals => $this->hasSameValueSet($actualValues, $expectedValues),
                ComparisonOperator::NotEquals => !$this->hasSameValueSet($actualValues, $expectedValues),
                ComparisonOperator::Contains => $this->containsAllValues($actualValues, $expectedValues),
                ComparisonOperator::InSet => $this->containsAllValues($expectedValues, $actualValues),
                default => false,
            };
        }

        return match ($comparison) {
            ComparisonOperator::Equals => $actual === $normalizedExpected,
            ComparisonOperator::NotEquals => $actual !== $normalizedExpected,
            ComparisonOperator::GreaterThan => $actual > $normalizedExpected,
            ComparisonOperator::GreaterOrEqual => $actual >= $normalizedExpected,
            ComparisonOperator::LessThan => $actual < $normalizedExpected,
            ComparisonOperator::LessOrEqual => $actual <= $normalizedExpected,
            ComparisonOperator::Contains => str_contains(mb_strtolower((string) $actual), mb_strtolower((string) $normalizedExpected)),
            ComparisonOperator::InSet => in_array($actual, array_map(fn (string $item): mixed => $this->normalizeTypedValue($condition->getFieldType(), $condition->getName(), trim($item)), explode(',', (string) $expected)), true),
            ComparisonOperator::IsTrue => $actual === true,
            ComparisonOperator::IsFalse => $actual === false,
        };
    }

    /**
     * @param array<int, ResultField> $resultFieldsById
     * @return array<int, array{resultFieldId:int, resultFieldName:string, resultFieldCode:string, value:mixed}>
     */
    private function buildOutputValues(Outcome $outcome, array $resultFieldsById): array
    {
        $outputValues = [];

        foreach ($outcome->getResultValues() as $resultValue) {
            $resultFieldId = (int) ($resultValue['resultFieldId'] ?? 0);
            $resultField = $resultFieldsById[$resultFieldId] ?? null;
            if (!$resultField instanceof ResultField) {
                continue;
            }

            $outputValues[] = [
                'resultFieldId' => $resultFieldId,
                'resultFieldName' => $resultField->getName(),
                'resultFieldCode' => $resultField->getCode(),
                'value' => $this->normalizeTypedValue($resultField->getFieldType(), $resultField->getName(), $resultValue['value'] ?? null),
            ];
        }

        return $outputValues;
    }

    /**
     * @param array<int, Condition> $conditionsById
     * @param array<int, ResultField> $resultFieldsById
     * @param array<int, array{conditionId:int, conditionName:string, value:mixed}> $normalizedValues
     * @param array<int, array{resultFieldId:int, resultFieldName:string, resultFieldCode:string, value:mixed}> $outputValues
     */
    private function assertCrossFieldValidation(Parameter $parameter, array $conditionsById, array $resultFieldsById, array $normalizedValues, array $outputValues): void
    {
        if (!$this->crossFieldValidationService instanceof CrossFieldValidationService) {
            return;
        }

        $resultValuesById = [];
        foreach ($outputValues as $outputValue) {
            $resultValuesById[(int) ($outputValue['resultFieldId'] ?? 0)] = ['value' => $outputValue['value'] ?? null];
        }

        $this->crossFieldValidationService->validate($parameter, $conditionsById, $resultFieldsById, $normalizedValues, $resultValuesById);
    }

    private function normalizeTypedValue(ConditionFieldType $fieldType, string $fieldName, mixed $value): mixed
    {
        if (is_array($value)) {
            return array_values(array_filter(
                array_map(fn (mixed $item): mixed => $this->normalizeTypedValue($fieldType, $fieldName, $item), $value),
                static fn (mixed $item): bool => null !== $item && '' !== $item
            ));
        }

        if ($value === null || $value === '') {
            return null;
        }

        try {
            return match ($fieldType) {
                ConditionFieldType::Number => (float) $value,
                ConditionFieldType::Boolean => filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? false,
                ConditionFieldType::Date => (new \DateTimeImmutable((string) $value))->format('Y-m-d'),
                ConditionFieldType::Parameter => $this->normalizeRuleReferenceValue($fieldName, $value),
                default => trim((string) $value),
            };
        } catch (\Throwable $exception) {
            throw new BusinessRuleViolationException(sprintf(RuleEvaluationMessages::FIELD_VALUE_INVALID, $fieldName), previous: $exception);
        }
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

    private function isEmptyNormalizedValue(mixed $value): bool
    {
        return null === $value || (is_array($value) && [] === $value);
    }

    /**
     * @param array<int, array{conditionId:int, conditionName:string, value:mixed}> $normalizedValues
     */
    private function hasArrayNormalizedValue(array $normalizedValues): bool
    {
        foreach ($normalizedValues as $entry) {
            if (is_array($entry['value'] ?? null)) {
                return true;
            }
        }

        return false;
    }

    private function normalizeRuleReferenceValue(string $fieldName, mixed $value): int
    {
        $normalizedValue = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (false === $normalizedValue) {
            throw new BusinessRuleViolationException(sprintf(RuleEvaluationMessages::FIELD_VALUE_INVALID, $fieldName));
        }

        return $normalizedValue;
    }

    private function assertReferencedRuleValueIsValid(Condition $condition, mixed $value): void
    {
        if (ConditionFieldType::Parameter !== $condition->getFieldType() || null === $value) {
            return;
        }

        $referencedParameter = $condition->getReferencedParameter();
        if (
            !$referencedParameter instanceof Parameter
            || !$this->decisionRuleRepository->existsByIdForParameter((int) $value, $referencedParameter)
        ) {
            throw new BusinessRuleViolationException(sprintf(
                RuleEvaluationMessages::REFERENCED_RULE_INVALID,
                $condition->getName(),
                $referencedParameter?->getName() ?? 'referenciado'
            ));
        }
    }

    /**
     * @param array<int, Condition> $conditions
     * @param array<int, array{conditionId:int, conditionName:string, value:mixed}> $normalizedValues
     */
    private function assertDependentConditionValues(array $conditions, array $normalizedValues): void
    {
        foreach ($conditions as $condition) {
            $parentCondition = $condition->getDependsOnCondition();
            if (!$parentCondition instanceof Condition) {
                continue;
            }

            $conditionId = (int) $condition->getId();
            $parentConditionId = (int) $parentCondition->getId();
            $actualValue = $normalizedValues[$conditionId]['value'] ?? null;
            if ($this->isEmptyNormalizedValue($actualValue)) {
                continue;
            }

            $parentValue = $normalizedValues[$parentConditionId]['value'] ?? null;
            if ($this->isEmptyNormalizedValue($parentValue)) {
                throw new BusinessRuleViolationException(sprintf(
                    RuleEvaluationMessages::DEPENDENT_CONDITION_REQUIRED,
                    $condition->getName(),
                    $parentCondition->getName()
                ));
            }

            if (!$this->dependentValueMatchesParent($condition, $actualValue, $parentValue)) {
                throw new BusinessRuleViolationException(sprintf(
                    RuleEvaluationMessages::DEPENDENT_VALUE_INVALID,
                    $condition->getName(),
                    $parentCondition->getName()
                ));
            }
        }
    }

    private function dependentValueMatchesParent(Condition $condition, mixed $actualValue, mixed $parentValue): bool
    {
        $optionList = $condition->getOptionList();
        if (!$optionList instanceof OptionList) {
            return true;
        }

        $actualValues = is_array($actualValue) ? array_values($actualValue) : [$actualValue];
        $parentValues = array_map(static fn (mixed $item): string => trim((string) $item), is_array($parentValue) ? array_values($parentValue) : [$parentValue]);

        foreach ($actualValues as $value) {
            $item = $this->findActiveOptionListItemByValue($optionList, (string) $value);
            if (!$item instanceof OptionListItem) {
                return false;
            }

            $itemParentValue = $item->getParentValue();
            if (null === $itemParentValue || !in_array(trim($itemParentValue), $parentValues, true)) {
                return false;
            }
        }

        return true;
    }

    private function findActiveOptionListItemByValue(OptionList $optionList, string $value): ?OptionListItem
    {
        foreach ($optionList->getItems() as $item) {
            if ($item instanceof OptionListItem && $item->isActive() && $item->getValue() === $value) {
                return $item;
            }
        }

        return null;
    }
}
