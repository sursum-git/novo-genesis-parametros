<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Condition;
use App\Entity\Parameter;
use App\Entity\ResultField;
use App\Entity\ValueValidationRule;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ValueValidationRule>
 */
class ValueValidationRuleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ValueValidationRule::class);
    }

    /**
     * @return array<int, ValueValidationRule>
     */
    public function findActiveByParameter(Parameter|int $parameter): array
    {
        $parameterId = $parameter instanceof Parameter ? (int) $parameter->getId() : (int) $parameter;

        return $this->findBy(['parameter' => $parameterId, 'active' => true], ['name' => 'ASC', 'id' => 'ASC']);
    }

    public function usesCondition(Condition $condition): bool
    {
        if ($this->count(['targetCondition' => $condition]) > 0) {
            return true;
        }

        $conditionId = (int) $condition->getId();
        foreach ($this->findBy(['parameter' => $condition->getParameter()]) as $rule) {
            foreach ($rule->getCriteria() as $criterion) {
                if (
                    is_array($criterion)
                    && ($criterion['sourceType'] ?? null) === ValueValidationRule::TARGET_CONDITION
                    && (int) ($criterion['sourceId'] ?? 0) === $conditionId
                ) {
                    return true;
                }
            }
        }

        return false;
    }

    public function usesResultField(ResultField $resultField): bool
    {
        if ($this->count(['targetResultField' => $resultField]) > 0) {
            return true;
        }

        $resultFieldId = (int) $resultField->getId();
        foreach ($this->findBy(['parameter' => $resultField->getParameter()]) as $rule) {
            foreach ($rule->getCriteria() as $criterion) {
                if (
                    is_array($criterion)
                    && ($criterion['sourceType'] ?? null) === ValueValidationRule::TARGET_RESULT
                    && (int) ($criterion['sourceId'] ?? 0) === $resultFieldId
                ) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param array<int, int> $conditionIds
     */
    public function usesAnyConditionValue(array $conditionIds, string $value): bool
    {
        $conditionIds = array_values(array_unique(array_filter(array_map('intval', $conditionIds))));
        if ([] === $conditionIds) {
            return false;
        }

        foreach ($this->findBy([], ['id' => 'ASC']) as $rule) {
            if (
                $rule->getTargetCondition() instanceof Condition
                && in_array((int) $rule->getTargetCondition()->getId(), $conditionIds, true)
                && $this->valueContains($rule->getAllowedValues(), $value)
            ) {
                return true;
            }

            foreach ($rule->getCriteria() as $criterion) {
                if (
                    is_array($criterion)
                    && ($criterion['sourceType'] ?? null) === ValueValidationRule::TARGET_CONDITION
                    && in_array((int) ($criterion['sourceId'] ?? 0), $conditionIds, true)
                    && $this->valueContains($criterion['value'] ?? null, $value)
                ) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param array<int, int> $resultFieldIds
     */
    public function usesAnyResultFieldValue(array $resultFieldIds, string $value): bool
    {
        $resultFieldIds = array_values(array_unique(array_filter(array_map('intval', $resultFieldIds))));
        if ([] === $resultFieldIds) {
            return false;
        }

        foreach ($this->findBy([], ['id' => 'ASC']) as $rule) {
            if (
                $rule->getTargetResultField() instanceof ResultField
                && in_array((int) $rule->getTargetResultField()->getId(), $resultFieldIds, true)
                && $this->valueContains($rule->getAllowedValues(), $value)
            ) {
                return true;
            }

            foreach ($rule->getCriteria() as $criterion) {
                if (
                    is_array($criterion)
                    && ($criterion['sourceType'] ?? null) === ValueValidationRule::TARGET_RESULT
                    && in_array((int) ($criterion['sourceId'] ?? 0), $resultFieldIds, true)
                    && $this->valueContains($criterion['value'] ?? null, $value)
                ) {
                    return true;
                }
            }
        }

        return false;
    }

    private function valueContains(mixed $actual, string $expected): bool
    {
        if (is_array($actual)) {
            foreach ($actual as $item) {
                if ($this->valueContains($item, $expected)) {
                    return true;
                }
            }

            return false;
        }

        foreach (explode(',', (string) $actual) as $item) {
            if (trim($item) === $expected) {
                return true;
            }
        }

        return false;
    }
}
