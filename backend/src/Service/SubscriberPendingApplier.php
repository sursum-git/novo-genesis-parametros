<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Condition;
use App\Entity\DataSource;
use App\Entity\DecisionRule;
use App\Entity\OptionList;
use App\Entity\Outcome;
use App\Entity\Parameter;
use App\Entity\ParameterStructureVersion;
use App\Entity\ResultField;
use App\Enum\ConditionFieldType;
use App\Enum\FieldSourceType;
use App\Validation\SynchronizationMessages;
use Doctrine\ORM\EntityManagerInterface;

final class SubscriberPendingApplier
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    /**
     * @param array<string, mixed> $pending
     * @return array<string, mixed>
     */
    public function apply(array $pending): array
    {
        $sourceObjectType = (string) ($pending['sourceObjectType'] ?? $pending['source_object_type'] ?? '');
        $payload = $pending['payload'] ?? [];
        if (!is_array($payload)) {
            throw new \InvalidArgumentException(SynchronizationMessages::APPLIER_INVALID_PAYLOAD);
        }

        return match ($sourceObjectType) {
            'parameter' => $this->applyParameter($payload),
            'parameter_structure_version' => $this->applyStructureVersion($payload),
            'condition' => $this->applyCondition($payload),
            'result_field' => $this->applyResultField($payload),
            'outcome' => $this->applyOutcome($payload),
            'decision_rule' => $this->applyDecisionRule($payload),
            default => [
                'applied' => false,
                'status' => 'unsupported',
                'message' => sprintf(SynchronizationMessages::APPLIER_UNSUPPORTED_SOURCE, $sourceObjectType),
            ],
        };
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function applyParameter(array $payload): array
    {
        $code = trim((string) ($payload['code'] ?? $payload['parameterCode'] ?? ''));
        if ('' === $code) {
            throw new \InvalidArgumentException(SynchronizationMessages::APPLIER_PARAMETER_WITHOUT_CODE);
        }

        $parameter = $this->entityManager->getRepository(Parameter::class)->findOneBy(['code' => $code]);
        $created = false;
        if (!$parameter instanceof Parameter) {
            $parameter = (new Parameter())->setCode($code);
            $this->entityManager->persist($parameter);
            $created = true;
        }

        $parameter
            ->setName(trim((string) ($payload['name'] ?? $payload['parameterName'] ?? $code)))
            ->setParameterType(isset($payload['parameterType']) ? (string) $payload['parameterType'] : null)
            ->setRuleLookupCacheEnabled((bool) ($payload['ruleLookupCacheEnabled'] ?? true))
            ->setDescription(isset($payload['description']) ? (string) $payload['description'] : null);

        $this->entityManager->flush();

        return [
            'applied' => true,
            'status' => $created ? 'created' : 'updated',
            'objectType' => 'parameter',
            'localId' => $parameter->getId(),
            'code' => $parameter->getCode(),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function applyStructureVersion(array $payload): array
    {
        $parameterCode = trim((string) ($payload['parameterCode'] ?? ''));
        $versionNumber = (int) ($payload['versionNumber'] ?? 0);
        if ('' === $parameterCode || $versionNumber < 1) {
            throw new \InvalidArgumentException(SynchronizationMessages::APPLIER_STRUCTURE_VERSION_WITHOUT_PARAMETER_OR_VERSION);
        }

        $parameter = $this->entityManager->getRepository(Parameter::class)->findOneBy(['code' => $parameterCode]);
        if (!$parameter instanceof Parameter) {
            throw new \InvalidArgumentException(sprintf(SynchronizationMessages::APPLIER_PARAMETER_NOT_FOUND, $parameterCode));
        }

        $structureVersion = $this->entityManager->getRepository(ParameterStructureVersion::class)->findOneBy([
            'parameter' => $parameter,
            'versionNumber' => $versionNumber,
        ]);
        $created = false;
        if (!$structureVersion instanceof ParameterStructureVersion) {
            $structureVersion = (new ParameterStructureVersion())
                ->setParameter($parameter)
                ->setVersionNumber($versionNumber);
            $this->entityManager->persist($structureVersion);
            $created = true;
        }

        $structureVersion
            ->setReason(trim((string) ($payload['reason'] ?? 'Sincronizacao estrutural')))
            ->setDescription(isset($payload['description']) ? (string) $payload['description'] : null)
            ->setActive((bool) ($payload['active'] ?? true));

        $this->entityManager->flush();

        return [
            'applied' => true,
            'status' => $created ? 'created' : 'updated',
            'objectType' => 'parameter_structure_version',
            'localId' => $structureVersion->getId(),
            'parameterCode' => $parameterCode,
            'versionNumber' => $versionNumber,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function applyCondition(array $payload): array
    {
        $parameter = $this->requireParameter($payload);
        $code = $this->requireCode($payload, 'condicao');

        $condition = $this->entityManager->getRepository(Condition::class)->findOneBy([
            'parameter' => $parameter,
            'code' => $code,
        ]);
        $created = false;
        if (!$condition instanceof Condition) {
            $condition = (new Condition())
                ->setParameter($parameter)
                ->setCode($code);
            $this->entityManager->persist($condition);
            $created = true;
        }

        $fieldType = (string) ($payload['fieldType'] ?? ConditionFieldType::Text->value);
        $sourceType = (string) ($payload['sourceType'] ?? FieldSourceType::Manual->value);

        $condition
            ->setName(trim((string) ($payload['name'] ?? $code)))
            ->setFieldType($fieldType)
            ->setSourceType($sourceType)
            ->setRequired((bool) ($payload['required'] ?? false))
            ->setMultipleValues((bool) ($payload['multipleValues'] ?? false))
            ->setWeight($payload['weight'] ?? 0)
            ->setOptions(is_array($payload['options'] ?? null) ? $payload['options'] : [])
            ->setDescription(isset($payload['description']) ? (string) $payload['description'] : null)
            ->setStructureVersion($this->findStructureVersion($parameter, $payload))
            ->setOptionList($this->findOptionalByCode(OptionList::class, $payload['optionListCode'] ?? null))
            ->setDataSource($this->findOptionalByCode(DataSource::class, $payload['dataSourceCode'] ?? null))
            ->setReferencedParameter($this->findOptionalParameter((string) ($payload['referencedParameterCode'] ?? '')))
            ->setDependsOnCondition($this->findOptionalCondition($parameter, (string) ($payload['dependsOnConditionCode'] ?? '')));

        $this->entityManager->flush();

        return [
            'applied' => true,
            'status' => $created ? 'created' : 'updated',
            'objectType' => 'condition',
            'localId' => $condition->getId(),
            'parameterCode' => $parameter->getCode(),
            'code' => $condition->getCode(),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function applyResultField(array $payload): array
    {
        $parameter = $this->requireParameter($payload);
        $code = $this->requireCode($payload, 'campo de resultado');

        $resultField = $this->entityManager->getRepository(ResultField::class)->findOneBy([
            'parameter' => $parameter,
            'code' => $code,
        ]);
        $created = false;
        if (!$resultField instanceof ResultField) {
            $resultField = (new ResultField())
                ->setParameter($parameter)
                ->setCode($code);
            $this->entityManager->persist($resultField);
            $created = true;
        }

        $resultField
            ->setName(trim((string) ($payload['name'] ?? $code)))
            ->setFieldType((string) ($payload['fieldType'] ?? ConditionFieldType::Text->value))
            ->setSourceType((string) ($payload['sourceType'] ?? FieldSourceType::Manual->value))
            ->setRequired((bool) ($payload['required'] ?? false))
            ->setMultipleValues((bool) ($payload['multipleValues'] ?? false))
            ->setOptions(is_array($payload['options'] ?? null) ? $payload['options'] : [])
            ->setDescription(isset($payload['description']) ? (string) $payload['description'] : null)
            ->setStructureVersion($this->findStructureVersion($parameter, $payload))
            ->setOptionList($this->findOptionalByCode(OptionList::class, $payload['optionListCode'] ?? null))
            ->setDataSource($this->findOptionalByCode(DataSource::class, $payload['dataSourceCode'] ?? null));

        $this->entityManager->flush();

        return [
            'applied' => true,
            'status' => $created ? 'created' : 'updated',
            'objectType' => 'result_field',
            'localId' => $resultField->getId(),
            'parameterCode' => $parameter->getCode(),
            'code' => $resultField->getCode(),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function applyOutcome(array $payload): array
    {
        $parameter = $this->requireParameter($payload);
        $code = $this->requireCode($payload, 'resultado');

        $outcome = $this->entityManager->getRepository(Outcome::class)->findOneBy([
            'parameter' => $parameter,
            'code' => $code,
        ]);
        $created = false;
        if (!$outcome instanceof Outcome) {
            $outcome = (new Outcome())
                ->setParameter($parameter)
                ->setCode($code);
            $this->entityManager->persist($outcome);
            $created = true;
        }

        $outcome
            ->setName(trim((string) ($payload['name'] ?? $code)))
            ->setDescription(isset($payload['description']) ? (string) $payload['description'] : null)
            ->setResultValues($this->mapResultValuesToLocalIds($parameter, $payload));

        $this->entityManager->flush();

        return [
            'applied' => true,
            'status' => $created ? 'created' : 'updated',
            'objectType' => 'outcome',
            'localId' => $outcome->getId(),
            'parameterCode' => $parameter->getCode(),
            'code' => $outcome->getCode(),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function applyDecisionRule(array $payload): array
    {
        $parameter = $this->requireParameter($payload);
        $name = trim((string) ($payload['name'] ?? ''));
        if ('' === $name) {
            throw new \InvalidArgumentException(SynchronizationMessages::APPLIER_RULE_WITHOUT_NAME);
        }

        $ruleVersion = (int) ($payload['ruleVersion'] ?? 1);
        $rule = $this->entityManager->getRepository(DecisionRule::class)->findOneBy([
            'parameter' => $parameter,
            'name' => $name,
            'ruleVersion' => $ruleVersion,
        ]);
        $created = false;
        if (!$rule instanceof DecisionRule) {
            $rule = (new DecisionRule())
                ->setParameter($parameter)
                ->setName($name)
                ->setRuleVersion($ruleVersion);
            $this->entityManager->persist($rule);
            $created = true;
        }

        $outcome = $this->findOutcomeByCode($parameter, (string) ($payload['outcomeCode'] ?? ''));

        $rule
            ->setDescription(isset($payload['description']) ? (string) $payload['description'] : null)
            ->setRuleVersion($ruleVersion)
            ->setChangeReason(isset($payload['changeReason']) ? (string) $payload['changeReason'] : null)
            ->setStructureVersion($this->findStructureVersion($parameter, $payload))
            ->setPriority($payload['priority'] ?? null)
            ->setCalculatedPriority($payload['calculatedPriority'] ?? 0)
            ->setConsideredPriority($payload['consideredPriority'] ?? ($payload['calculatedPriority'] ?? 0))
            ->setSpecificConditionCount($payload['specificConditionCount'] ?? 0)
            ->setActive((bool) ($payload['active'] ?? true))
            ->setValidFrom(isset($payload['validFrom']) ? (string) $payload['validFrom'] : new \DateTimeImmutable())
            ->setValidUntil(isset($payload['validUntil']) ? $payload['validUntil'] : null)
            ->setOutcome($outcome)
            ->setClauses($this->mapClausesToLocalConditionIds($parameter, $payload));

        $this->entityManager->flush();

        return [
            'applied' => true,
            'status' => $created ? 'created' : 'updated',
            'objectType' => 'decision_rule',
            'localId' => $rule->getId(),
            'parameterCode' => $parameter->getCode(),
            'name' => $rule->getName(),
            'ruleVersion' => $rule->getRuleVersion(),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function requireParameter(array $payload): Parameter
    {
        $parameterCode = trim((string) ($payload['parameterCode'] ?? $payload['codeParameter'] ?? ''));
        if ('' === $parameterCode) {
            throw new \InvalidArgumentException(SynchronizationMessages::APPLIER_PAYLOAD_WITHOUT_PARAMETER_CODE);
        }

        $parameter = $this->entityManager->getRepository(Parameter::class)->findOneBy(['code' => $parameterCode]);
        if (!$parameter instanceof Parameter) {
            throw new \InvalidArgumentException(sprintf(SynchronizationMessages::APPLIER_PARAMETER_NOT_FOUND, $parameterCode));
        }

        return $parameter;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function requireCode(array $payload, string $label): string
    {
        $code = trim((string) ($payload['code'] ?? ''));
        if ('' === $code) {
            throw new \InvalidArgumentException(sprintf(SynchronizationMessages::APPLIER_CODE_REQUIRED, $label));
        }

        return $code;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function findStructureVersion(Parameter $parameter, array $payload): ?ParameterStructureVersion
    {
        $versionNumber = (int) ($payload['structureVersionNumber'] ?? $payload['versionNumber'] ?? 0);
        if ($versionNumber < 1) {
            return null;
        }

        $structureVersion = $this->entityManager->getRepository(ParameterStructureVersion::class)->findOneBy([
            'parameter' => $parameter,
            'versionNumber' => $versionNumber,
        ]);

        if (!$structureVersion instanceof ParameterStructureVersion) {
            throw new \InvalidArgumentException(sprintf(
                SynchronizationMessages::APPLIER_STRUCTURE_VERSION_NOT_FOUND,
                $versionNumber,
                $parameter->getCode(),
            ));
        }

        return $structureVersion;
    }

    private function findOptionalParameter(string $code): ?Parameter
    {
        $code = trim($code);
        if ('' === $code) {
            return null;
        }

        $parameter = $this->entityManager->getRepository(Parameter::class)->findOneBy(['code' => $code]);
        if (!$parameter instanceof Parameter) {
            throw new \InvalidArgumentException(sprintf(SynchronizationMessages::APPLIER_REFERENCED_PARAMETER_NOT_FOUND, $code));
        }

        return $parameter;
    }

    private function findOptionalCondition(Parameter $parameter, string $code): ?Condition
    {
        $code = trim($code);
        if ('' === $code) {
            return null;
        }

        $condition = $this->entityManager->getRepository(Condition::class)->findOneBy([
            'parameter' => $parameter,
            'code' => $code,
        ]);
        if (!$condition instanceof Condition) {
            throw new \InvalidArgumentException(sprintf(SynchronizationMessages::APPLIER_DEPENDENT_CONDITION_NOT_FOUND, $code));
        }

        return $condition;
    }

    /**
     * @template T of object
     * @param class-string<T> $className
     * @return T|null
     */
    private function findOptionalByCode(string $className, mixed $code): ?object
    {
        $code = trim((string) $code);
        if ('' === $code) {
            return null;
        }

        $entity = $this->entityManager->getRepository($className)->findOneBy(['code' => $code]);
        if (!$entity instanceof $className) {
            throw new \InvalidArgumentException(sprintf(SynchronizationMessages::APPLIER_REGISTRATION_NOT_FOUND, $code));
        }

        return $entity;
    }

    private function findOutcomeByCode(Parameter $parameter, string $code): Outcome
    {
        $code = trim($code);
        if ('' === $code) {
            throw new \InvalidArgumentException(SynchronizationMessages::APPLIER_RULE_WITHOUT_OUTCOME_CODE);
        }

        $outcome = $this->entityManager->getRepository(Outcome::class)->findOneBy([
            'parameter' => $parameter,
            'code' => $code,
        ]);
        if (!$outcome instanceof Outcome) {
            throw new \InvalidArgumentException(sprintf(SynchronizationMessages::APPLIER_OUTCOME_NOT_FOUND, $code));
        }

        return $outcome;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<int, array{resultFieldId:int, value:mixed}>
     */
    private function mapResultValuesToLocalIds(Parameter $parameter, array $payload): array
    {
        $resultValuesByCode = $payload['resultValuesByCode'] ?? null;
        if (!is_array($resultValuesByCode)) {
            $legacyValues = $payload['resultValues'] ?? [];
            return is_array($legacyValues) ? array_values($legacyValues) : [];
        }

        $mappedValues = [];
        foreach ($resultValuesByCode as $item) {
            if (!is_array($item)) {
                continue;
            }

            $resultField = $this->findResultFieldByCode($parameter, (string) ($item['resultFieldCode'] ?? ''));
            $mappedValues[] = [
                'resultFieldId' => $resultField->getId(),
                'value' => $item['value'] ?? null,
            ];
        }

        return $mappedValues;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<int, array{conditionId:int, operator:string, comparisonValue:mixed}>
     */
    private function mapClausesToLocalConditionIds(Parameter $parameter, array $payload): array
    {
        $clausesByCode = $payload['clausesByCode'] ?? null;
        if (!is_array($clausesByCode)) {
            $legacyClauses = $payload['clauses'] ?? [];
            return is_array($legacyClauses) ? array_values($legacyClauses) : [];
        }

        $mappedClauses = [];
        foreach ($clausesByCode as $item) {
            if (!is_array($item)) {
                continue;
            }

            $condition = $this->findConditionByCode($parameter, (string) ($item['conditionCode'] ?? ''));
            $mappedClauses[] = [
                'conditionId' => $condition->getId(),
                'operator' => (string) ($item['operator'] ?? 'equals'),
                'comparisonValue' => $item['comparisonValue'] ?? null,
            ];
        }

        return $mappedClauses;
    }

    private function findResultFieldByCode(Parameter $parameter, string $code): ResultField
    {
        $code = trim($code);
        $resultField = $this->entityManager->getRepository(ResultField::class)->findOneBy([
            'parameter' => $parameter,
            'code' => $code,
        ]);
        if (!$resultField instanceof ResultField) {
            throw new \InvalidArgumentException(sprintf(SynchronizationMessages::APPLIER_RESULT_FIELD_NOT_FOUND, $code));
        }

        return $resultField;
    }

    private function findConditionByCode(Parameter $parameter, string $code): Condition
    {
        $code = trim($code);
        $condition = $this->entityManager->getRepository(Condition::class)->findOneBy([
            'parameter' => $parameter,
            'code' => $code,
        ]);
        if (!$condition instanceof Condition) {
            throw new \InvalidArgumentException(sprintf(SynchronizationMessages::APPLIER_CONDITION_NOT_FOUND, $code));
        }

        return $condition;
    }
}
