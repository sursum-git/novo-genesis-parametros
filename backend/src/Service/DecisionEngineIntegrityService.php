<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\ApiRepository;
use App\Entity\Condition;
use App\Entity\DataSource;
use App\Entity\DatabaseRepository;
use App\Entity\DecisionRule;
use App\Entity\Outcome;
use App\Entity\OptionList;
use App\Entity\OptionListItem;
use App\Entity\Parameter;
use App\Entity\ParameterGroup;
use App\Entity\ResultField;
use App\Entity\ValueValidationRule;
use App\Enum\ConditionFieldType;
use App\Enum\ComparisonOperator;
use App\Exception\BusinessRuleViolationException;
use App\Repository\ConditionRepository;
use App\Repository\DataSourceRepository;
use App\Repository\DecisionEvaluationRepository;
use App\Repository\DecisionRuleRepository;
use App\Repository\OutcomeRepository;
use App\Repository\ParameterRepository;
use App\Repository\ResultFieldRepository;
use App\Repository\ValueValidationRuleRepository;
use App\Validation\ApiRepositoryMessages;
use App\Validation\ConditionMessages;
use App\Validation\DatabaseRepositoryMessages;
use App\Validation\DataSourceMessages;
use App\Validation\DecisionRuleMessages;
use App\Validation\OptionListMessages;
use App\Validation\OptionListItemMessages;
use App\Validation\OutcomeMessages;
use App\Validation\ParameterGroupMessages;
use App\Validation\ParameterMessages;
use App\Validation\ResultFieldMessages;
use App\Validation\ValidationMessages;
use App\Validation\ValueValidationRuleMessages;

class DecisionEngineIntegrityService
{
    public function __construct(
        private readonly ConditionRepository $conditionRepository,
        private readonly ResultFieldRepository $resultFieldRepository,
        private readonly DataSourceRepository $dataSourceRepository,
        private readonly DecisionRuleRepository $decisionRuleRepository,
        private readonly DecisionEvaluationRepository $decisionEvaluationRepository,
        private readonly ?ParameterRepository $parameterRepository = null,
        private readonly ?OutcomeRepository $outcomeRepository = null,
        private readonly ?ValueValidationRuleRepository $valueValidationRuleRepository = null,
    ) {
    }

    public function assertRuleCanBePersisted(DecisionRule $rule): void
    {
        $parameter = $this->requireParameter($rule->getParameter(), 'regra');
        $outcome = $rule->getOutcome();
        $validFrom = $rule->getValidFrom();
        $validUntil = $rule->getValidUntil();

        if (!$outcome instanceof Outcome) {
            throw new BusinessRuleViolationException(DecisionRuleMessages::OUTCOME_REQUIRED);
        }

        if (!$validFrom instanceof \DateTimeImmutable) {
            throw new BusinessRuleViolationException(DecisionRuleMessages::VALID_FROM_REQUIRED);
        }

        if ($validUntil instanceof \DateTimeImmutable && $validUntil < $validFrom) {
            throw new BusinessRuleViolationException(DecisionRuleMessages::VALID_UNTIL_BEFORE_FROM);
        }

        if ($outcome->getParameter()?->getId() !== $parameter->getId()) {
            throw new BusinessRuleViolationException(DecisionRuleMessages::OUTCOME_SAME_PARAMETER);
        }

        if ($rule->getPreviousRule() instanceof DecisionRule) {
            $previousRule = $rule->getPreviousRule();
            if ($previousRule === $rule) {
                throw new BusinessRuleViolationException(DecisionRuleMessages::PREVIOUS_NOT_ITSELF);
            }

            if ($previousRule->getParameter()?->getId() !== $parameter->getId()) {
                throw new BusinessRuleViolationException(DecisionRuleMessages::PREVIOUS_SAME_PARAMETER);
            }

            if ($rule->getRuleVersion() <= $previousRule->getRuleVersion()) {
                throw new BusinessRuleViolationException(DecisionRuleMessages::VERSION_GREATER_THAN_PREVIOUS);
            }
        }

        if (
            $rule->getStructureVersion() instanceof \App\Entity\ParameterStructureVersion
            && $rule->getStructureVersion()->getParameter()?->getId() !== $parameter->getId()
        ) {
            throw new BusinessRuleViolationException(DecisionRuleMessages::STRUCTURE_VERSION_SAME_PARAMETER);
        }

        $clauses = $rule->getClauses();
        if ([] === $clauses) {
            if ([] !== $this->conditionRepository->findByParameter($parameter)) {
                throw new BusinessRuleViolationException(DecisionRuleMessages::CONDITION_REQUIRED_WHEN_PARAMETER_HAS_CONDITIONS);
            }

            return;
        }

        foreach ($clauses as $index => $clause) {
            if (!is_array($clause)) {
                throw new BusinessRuleViolationException(sprintf(DecisionRuleMessages::CLAUSE_INVALID, $index + 1));
            }

            $conditionId = filter_var($clause['conditionId'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (false === $conditionId) {
                throw new BusinessRuleViolationException(sprintf(DecisionRuleMessages::CLAUSE_CONDITION_REQUIRED, $index + 1));
            }

            $condition = $this->conditionRepository->findOneByIdForParameter($conditionId, $parameter);
            if (!$condition instanceof Condition) {
                throw new BusinessRuleViolationException(sprintf(DecisionRuleMessages::CLAUSE_CONDITION_NOT_FOUND, $index + 1));
            }

            $operator = ComparisonOperator::tryFrom((string) ($clause['operator'] ?? ''));
            if (!$operator instanceof ComparisonOperator) {
                throw new BusinessRuleViolationException(sprintf(DecisionRuleMessages::CLAUSE_OPERATOR_INVALID, $index + 1));
            }

            $comparisonValue = $clause['comparisonValue'] ?? null;
            if (!in_array($operator, [ComparisonOperator::IsTrue, ComparisonOperator::IsFalse], true) && $this->isBlank($comparisonValue)) {
                throw new BusinessRuleViolationException(sprintf(DecisionRuleMessages::CLAUSE_COMPARISON_VALUE_REQUIRED, $index + 1));
            }

            if (ConditionFieldType::Parameter === $condition->getFieldType()) {
                $referencedParameter = $condition->getReferencedParameter();
                $referencedRuleId = filter_var($comparisonValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if (
                    !$referencedParameter instanceof Parameter
                    || false === $referencedRuleId
                    || !$this->decisionRuleRepository->existsByIdForParameter($referencedRuleId, $referencedParameter)
                ) {
                    throw new BusinessRuleViolationException(sprintf(
                        DecisionRuleMessages::CLAUSE_REFERENCED_RULE_INVALID,
                        $index + 1,
                        $condition->getName()
                    ));
                }
            }
        }
    }

    public function assertOutcomeCanBePersisted(Outcome $outcome): void
    {
        $parameter = $this->requireParameter($outcome->getParameter(), 'combinacao de resultados');
        $resultValues = $outcome->getResultValues();

        if ([] === $resultValues) {
            throw new BusinessRuleViolationException(OutcomeMessages::RESULT_FIELD_REQUIRED);
        }

        $resultFields = $this->resultFieldRepository->findByParameter($parameter);
        $resultFieldsById = [];
        foreach ($resultFields as $resultField) {
            $resultFieldsById[(int) $resultField->getId()] = $resultField;
        }

        $providedFieldIds = [];
        foreach ($resultValues as $index => $resultValue) {
            if (!is_array($resultValue)) {
                throw new BusinessRuleViolationException(sprintf(OutcomeMessages::VALUE_INVALID, $index + 1));
            }

            $resultFieldId = filter_var($resultValue['resultFieldId'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (false === $resultFieldId) {
                throw new BusinessRuleViolationException(sprintf(OutcomeMessages::VALUE_RESULT_FIELD_REQUIRED, $index + 1));
            }

            if (!$this->resultFieldRepository->existsByIdForParameter($resultFieldId, $parameter)) {
                throw new BusinessRuleViolationException(sprintf(OutcomeMessages::VALUE_RESULT_FIELD_NOT_FOUND, $index + 1));
            }

            if (in_array($resultFieldId, $providedFieldIds, true)) {
                throw new BusinessRuleViolationException(sprintf(OutcomeMessages::VALUE_RESULT_FIELD_DUPLICATED, $resultFieldId));
            }

            $providedFieldIds[] = $resultFieldId;

            $resultField = $resultFieldsById[$resultFieldId] ?? null;
            if ($resultField instanceof ResultField) {
                $value = $resultValue['value'] ?? null;
                if ($resultField->isMultipleValues()) {
                    if (null !== $value && !is_array($value)) {
                        throw new BusinessRuleViolationException(sprintf(OutcomeMessages::RESULT_FIELD_LIST_ONLY, $resultField->getName()));
                    }

                    $filteredValues = is_array($value)
                        ? array_values(array_filter($value, fn (mixed $item): bool => !$this->isBlank($item)))
                        : [];

                    if ($resultField->isRequired() && [] === $filteredValues) {
                        throw new BusinessRuleViolationException(sprintf(OutcomeMessages::RESULT_FIELD_AT_LEAST_ONE_VALUE, $resultField->getName()));
                    }
                } else {
                    if (is_array($value)) {
                        throw new BusinessRuleViolationException(sprintf(OutcomeMessages::RESULT_FIELD_NO_MULTIPLE_VALUES, $resultField->getName()));
                    }

                    if ($resultField->isRequired() && $this->isBlank($value)) {
                        throw new BusinessRuleViolationException(sprintf(OutcomeMessages::RESULT_FIELD_VALUE_REQUIRED, $resultField->getName()));
                    }
                }
            }
        }

        foreach ($resultFields as $resultField) {
            if ($resultField->isRequired() && !in_array((int) $resultField->getId(), $providedFieldIds, true)) {
                throw new BusinessRuleViolationException(sprintf(OutcomeMessages::REQUIRED_RESULT_FIELD_MISSING, $resultField->getName()));
            }
        }
    }

    public function assertConditionCanBeDeleted(Condition $condition): void
    {
        if ($this->decisionRuleRepository->usesCondition($condition)) {
            throw new BusinessRuleViolationException(ConditionMessages::DELETE_BLOCKED_BY_RULE);
        }

        if ($this->valueValidationRuleRepository?->usesCondition($condition)) {
            throw new BusinessRuleViolationException(ConditionMessages::DELETE_BLOCKED_BY_VALIDATION);
        }
    }

    public function assertOutcomeCanBeDeleted(Outcome $outcome): void
    {
        if ($this->decisionRuleRepository->usesOutcome($outcome)) {
            throw new BusinessRuleViolationException(OutcomeMessages::DELETE_BLOCKED_BY_RULE);
        }

        if ($this->decisionEvaluationRepository->usesOutcome($outcome)) {
            throw new BusinessRuleViolationException(OutcomeMessages::DELETE_BLOCKED_BY_EVALUATION);
        }
    }

    public function assertResultFieldCanBeDeleted(ResultField $resultField): void
    {
        if ($this->outcomeRepository?->usesResultField($resultField)) {
            throw new BusinessRuleViolationException(ResultFieldMessages::DELETE_BLOCKED_BY_OUTCOME);
        }

        if ($this->valueValidationRuleRepository?->usesResultField($resultField)) {
            throw new BusinessRuleViolationException(ResultFieldMessages::DELETE_BLOCKED_BY_VALIDATION);
        }
    }

    public function assertValueValidationRuleCanBePersisted(ValueValidationRule $rule): void
    {
        $parameter = $this->requireParameter($rule->getParameter(), 'validacao cruzada');

        foreach ($rule->getCriteria() as $index => $criterion) {
            if (!is_array($criterion)) {
                throw new BusinessRuleViolationException(sprintf(ValueValidationRuleMessages::CRITERION_INVALID, $index + 1));
            }

            $sourceType = (string) ($criterion['sourceType'] ?? '');
            $sourceId = filter_var($criterion['sourceId'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (false === $sourceId) {
                throw new BusinessRuleViolationException(sprintf(ValueValidationRuleMessages::CRITERION_FIELD_REQUIRED, $index + 1));
            }

            if (ValueValidationRule::TARGET_CONDITION === $sourceType) {
                if (!$this->conditionRepository->existsByIdForParameter($sourceId, $parameter)) {
                    throw new BusinessRuleViolationException(sprintf(ValueValidationRuleMessages::CRITERION_CONDITION_NOT_FOUND, $index + 1));
                }
            } elseif (ValueValidationRule::TARGET_RESULT === $sourceType) {
                if (!$this->resultFieldRepository->existsByIdForParameter($sourceId, $parameter)) {
                    throw new BusinessRuleViolationException(sprintf(ValueValidationRuleMessages::CRITERION_RESULT_FIELD_NOT_FOUND, $index + 1));
                }
            } else {
                throw new BusinessRuleViolationException(sprintf(ValueValidationRuleMessages::CRITERION_SOURCE_TYPE_INVALID, $index + 1));
            }

            $operator = ComparisonOperator::tryFrom((string) ($criterion['operator'] ?? ''));
            if (!$operator instanceof ComparisonOperator) {
                throw new BusinessRuleViolationException(sprintf(ValueValidationRuleMessages::CRITERION_OPERATOR_INVALID, $index + 1));
            }

            if (!in_array($operator, [ComparisonOperator::IsTrue, ComparisonOperator::IsFalse], true) && $this->isBlank($criterion['value'] ?? null)) {
                throw new BusinessRuleViolationException(sprintf(ValueValidationRuleMessages::CRITERION_COMPARISON_VALUE_REQUIRED, $index + 1));
            }
        }
    }

    public function assertRuleCanBeDeleted(DecisionRule $rule): void
    {
        if ($this->decisionEvaluationRepository->usesRule($rule)) {
            throw new BusinessRuleViolationException(DecisionRuleMessages::DELETE_BLOCKED_BY_EVALUATION);
        }
    }

    public function assertRuleCanBeExpired(DecisionRule $rule, \DateTimeImmutable $validUntil): void
    {
        $validFrom = $rule->getValidFrom();
        if (!$validFrom instanceof \DateTimeImmutable) {
            throw new BusinessRuleViolationException(DecisionRuleMessages::EXPIRE_VALID_FROM_REQUIRED);
        }

        if ($rule->getValidUntil() instanceof \DateTimeImmutable) {
            throw new BusinessRuleViolationException(DecisionRuleMessages::EXPIRE_ALREADY_HAS_VALID_UNTIL);
        }

        $now = new \DateTimeImmutable();
        if ($validUntil < $now) {
            throw new BusinessRuleViolationException(DecisionRuleMessages::EXPIRE_VALID_UNTIL_IN_PAST);
        }

        if ($validUntil < $validFrom) {
            throw new BusinessRuleViolationException(DecisionRuleMessages::VALID_UNTIL_BEFORE_FROM);
        }
    }

    public function assertOptionListCanBeDeleted(OptionList $optionList): void
    {
        if ($this->conditionRepository->usesOptionList($optionList)) {
            throw new BusinessRuleViolationException(OptionListMessages::DELETE_BLOCKED_BY_CONDITION);
        }

        if ($this->resultFieldRepository->usesOptionList($optionList)) {
            throw new BusinessRuleViolationException(OptionListMessages::DELETE_BLOCKED_BY_RESULT_FIELD);
        }
    }

    public function assertOptionListItemCanBeDeleted(OptionListItem $optionListItem): void
    {
        $optionList = $optionListItem->getOptionList();
        if (!$optionList instanceof OptionList) {
            return;
        }

        $value = $optionListItem->getValue();
        $conditions = $this->conditionRepository->findBy(['optionList' => $optionList]);
        $conditionIds = array_map(static fn (Condition $condition): int => (int) $condition->getId(), $conditions);

        if ([] !== $conditionIds) {
            if ($this->decisionRuleRepository->usesAnyConditionValue($conditionIds, $value)) {
                throw new BusinessRuleViolationException(OptionListItemMessages::DELETE_BLOCKED_BY_RULE);
            }

            if ($this->valueValidationRuleRepository?->usesAnyConditionValue($conditionIds, $value)) {
                throw new BusinessRuleViolationException(OptionListItemMessages::DELETE_BLOCKED_BY_VALIDATION);
            }

            if ($this->decisionEvaluationRepository->usesAnyInputConditionValue($conditionIds, $value)) {
                throw new BusinessRuleViolationException(OptionListItemMessages::DELETE_BLOCKED_BY_EVALUATION);
            }
        }

        $resultFields = $this->resultFieldRepository->findBy(['optionList' => $optionList]);
        $resultFieldIds = array_map(static fn (ResultField $resultField): int => (int) $resultField->getId(), $resultFields);

        if ([] === $resultFieldIds) {
            return;
        }

        if ($this->outcomeRepository?->usesAnyResultFieldValue($resultFieldIds, $value)) {
            throw new BusinessRuleViolationException(OptionListItemMessages::DELETE_BLOCKED_BY_OUTCOME);
        }

        if ($this->valueValidationRuleRepository?->usesAnyResultFieldValue($resultFieldIds, $value)) {
            throw new BusinessRuleViolationException(OptionListItemMessages::DELETE_BLOCKED_BY_VALIDATION);
        }

        if ($this->decisionEvaluationRepository->usesAnyOutputResultFieldValue($resultFieldIds, $value)) {
            throw new BusinessRuleViolationException(OptionListItemMessages::DELETE_BLOCKED_BY_EVALUATION);
        }
    }

    public function assertDataSourceCanBeDeleted(DataSource $dataSource): void
    {
        if ($this->conditionRepository->usesDataSource($dataSource)) {
            throw new BusinessRuleViolationException(DataSourceMessages::DELETE_BLOCKED_BY_CONDITION);
        }

        if ($this->resultFieldRepository->usesDataSource($dataSource)) {
            throw new BusinessRuleViolationException(DataSourceMessages::DELETE_BLOCKED_BY_RESULT_FIELD);
        }
    }

    public function assertDatabaseRepositoryCanBeDeleted(DatabaseRepository $repository): void
    {
        if ($this->dataSourceRepository->usesDatabaseRepository($repository)) {
            throw new BusinessRuleViolationException(DatabaseRepositoryMessages::DELETE_BLOCKED_BY_DATA_SOURCE);
        }
    }

    public function assertApiRepositoryCanBeDeleted(ApiRepository $repository): void
    {
        if ($this->dataSourceRepository->usesApiRepository($repository)) {
            throw new BusinessRuleViolationException(ApiRepositoryMessages::DELETE_BLOCKED_BY_DATA_SOURCE);
        }
    }

    public function assertParameterGroupCanBeDeleted(ParameterGroup $parameterGroup): void
    {
        if ($this->parameterRepository?->usesParameterGroup($parameterGroup)) {
            throw new BusinessRuleViolationException(ParameterGroupMessages::DELETE_BLOCKED_BY_PARAMETER);
        }
    }

    public function assertParameterCanBeDeleted(Parameter $parameter): void
    {
        if ($this->conditionRepository->count(['parameter' => $parameter]) > 0) {
            throw new BusinessRuleViolationException(ParameterMessages::DELETE_BLOCKED_BY_CONDITION);
        }

        if ($this->resultFieldRepository->count(['parameter' => $parameter]) > 0) {
            throw new BusinessRuleViolationException(ParameterMessages::DELETE_BLOCKED_BY_RESULT_FIELD);
        }

        if ($this->outcomeRepository?->count(['parameter' => $parameter]) > 0) {
            throw new BusinessRuleViolationException(ParameterMessages::DELETE_BLOCKED_BY_OUTCOME);
        }

        if ($this->valueValidationRuleRepository?->count(['parameter' => $parameter]) > 0) {
            throw new BusinessRuleViolationException(ParameterMessages::DELETE_BLOCKED_BY_VALIDATION);
        }

        if ($this->decisionRuleRepository->count(['parameter' => $parameter]) > 0) {
            throw new BusinessRuleViolationException(ParameterMessages::DELETE_BLOCKED_BY_RULE);
        }

        if ($this->decisionEvaluationRepository->count(['parameter' => $parameter]) > 0) {
            throw new BusinessRuleViolationException(ParameterMessages::DELETE_BLOCKED_BY_EVALUATION);
        }
    }

    private function requireParameter(?Parameter $parameter, string $label): Parameter
    {
        if (!$parameter instanceof Parameter || null === $parameter->getId()) {
            throw new BusinessRuleViolationException(sprintf(ValidationMessages::PARAMETER_REQUIRED_FOR_CONTEXT, $label));
        }

        return $parameter;
    }

    private function isBlank(mixed $value): bool
    {
        return null === $value
            || (is_string($value) && '' === trim($value))
            || (is_array($value) && [] === array_values(array_filter($value, fn (mixed $item): bool => !$this->isBlank($item))));
    }
}
