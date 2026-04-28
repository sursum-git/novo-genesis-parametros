<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\DecisionRule;
use App\Entity\Parameter;
use App\Repository\ConditionRepository;

final class DecisionRulePriorityService
{
    public function __construct(
        private readonly ConditionRepository $conditionRepository,
    ) {
    }

    public function applyCalculatedPriorities(DecisionRule $rule): void
    {
        $parameter = $rule->getParameter();
        if (!$parameter instanceof Parameter || null === $parameter->getId()) {
            $rule
                ->setCalculatedPriority(0)
                ->setConsideredPriority($rule->getPriority() ?? 0)
                ->setSpecificConditionCount(0);

            return;
        }

        $conditionsById = [];
        foreach ($this->conditionRepository->findByParameter($parameter) as $condition) {
            $conditionsById[(int) $condition->getId()] = $condition;
        }

        $calculatedPriority = 0;
        $processedConditionIds = [];

        foreach ($rule->getClauses() as $clause) {
            if (!is_array($clause)) {
                continue;
            }

            $conditionId = filter_var($clause['conditionId'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (false === $conditionId || in_array($conditionId, $processedConditionIds, true)) {
                continue;
            }

            $processedConditionIds[] = $conditionId;
            $condition = $conditionsById[$conditionId] ?? null;
            $calculatedPriority += $condition?->getWeight() ?? 0;

            if ($condition) {
                foreach ($rule->getRuleClauses() as $ruleClause) {
                    if ($ruleClause->getConditionId() === $conditionId) {
                        $ruleClause->applyTypedComparisonValue($condition->getFieldType());
                    }
                }
            }
        }

        $rule
            ->setCalculatedPriority($calculatedPriority)
            ->setConsideredPriority($rule->getPriority() ?? $calculatedPriority)
            ->setSpecificConditionCount(count($processedConditionIds));
    }
}
