<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\DecisionEvaluation;
use App\Entity\DecisionRule;
use App\Entity\Outcome;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DecisionEvaluation>
 */
class DecisionEvaluationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DecisionEvaluation::class);
    }

    public function usesOutcome(Outcome $outcome): bool
    {
        return $this->count(['matchedOutcome' => $outcome]) > 0;
    }

    public function usesRule(DecisionRule $rule): bool
    {
        return $this->count(['matchedRule' => $rule]) > 0;
    }

    /**
     * @param array<int, int> $conditionIds
     */
    public function usesAnyInputConditionValue(array $conditionIds, string $value): bool
    {
        $conditionIds = array_values(array_unique(array_filter(array_map('intval', $conditionIds))));
        if ([] === $conditionIds) {
            return false;
        }

        foreach ($this->findBy([], ['id' => 'ASC']) as $evaluation) {
            foreach ($evaluation->getInputValues() as $inputValue) {
                if (!is_array($inputValue) || !in_array((int) ($inputValue['conditionId'] ?? 0), $conditionIds, true)) {
                    continue;
                }

                if ($this->valueContains($inputValue['value'] ?? null, $value)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param array<int, int> $resultFieldIds
     */
    public function usesAnyOutputResultFieldValue(array $resultFieldIds, string $value): bool
    {
        $resultFieldIds = array_values(array_unique(array_filter(array_map('intval', $resultFieldIds))));
        if ([] === $resultFieldIds) {
            return false;
        }

        foreach ($this->findBy([], ['id' => 'ASC']) as $evaluation) {
            foreach ($evaluation->getOutputValues() as $outputValue) {
                if (!is_array($outputValue) || !in_array((int) ($outputValue['resultFieldId'] ?? 0), $resultFieldIds, true)) {
                    continue;
                }

                if ($this->valueContains($outputValue['value'] ?? null, $value)) {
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

        return trim((string) $actual) === $expected;
    }
}
