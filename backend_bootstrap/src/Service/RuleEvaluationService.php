<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Condition;
use App\Entity\DecisionRule;
use App\Enum\ComparisonOperator;
use App\Enum\ConditionFieldType;
use App\Model\DecisionMatch;
use Doctrine\ORM\EntityManagerInterface;

final class RuleEvaluationService
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function resolve(array $values): DecisionMatch
    {
        $conditions = $this->entityManager->getRepository(Condition::class)->findAll();
        $rules = $this->entityManager->getRepository(DecisionRule::class)->findBy(['active' => true], ['priority' => 'DESC', 'id' => 'ASC']);

        $conditionsById = [];
        foreach ($conditions as $condition) {
            $conditionsById[$condition->getId()] = $condition;
        }

        $normalizedValues = [];
        foreach ($values as $entry) {
            $conditionId = (int) ($entry['conditionId'] ?? 0);
            $condition = $conditionsById[$conditionId] ?? null;

            if (!$condition instanceof Condition) {
                throw new \InvalidArgumentException('Uma das condicoes informadas nao existe.');
            }

            $normalizedValues[$conditionId] = [
                'conditionId' => $conditionId,
                'conditionName' => $condition->getName(),
                'value' => $this->normalizeValue($condition, $entry['value'] ?? null),
            ];
        }

        foreach ($conditions as $condition) {
            if ($condition->isRequired() && !array_key_exists((int) $condition->getId(), $normalizedValues)) {
                throw new \InvalidArgumentException(sprintf('A condicao obrigatoria "%s" nao foi informada.', $condition->getName()));
            }
        }

        foreach ($rules as $rule) {
            if ($this->matches($rule, $conditionsById, $normalizedValues)) {
                $outcome = $rule->getOutcome();

                return new DecisionMatch(
                    true,
                    $rule,
                    $outcome,
                    array_values($normalizedValues),
                    sprintf('A regra "%s" foi satisfeita e apontou o resultado "%s".', $rule->getName(), $outcome?->getName() ?? 'sem nome')
                );
            }
        }

        return new DecisionMatch(false, null, null, array_values($normalizedValues), 'Nenhuma regra ativa correspondeu aos valores informados.');
    }

    private function matches(DecisionRule $rule, array $conditionsById, array $normalizedValues): bool
    {
        foreach ($rule->getClauses() as $clause) {
            $conditionId = (int) ($clause['conditionId'] ?? 0);
            $condition = $conditionsById[$conditionId] ?? null;
            $actual = $normalizedValues[$conditionId]['value'] ?? null;

            if (!$condition instanceof Condition || !$this->compare($condition, $actual, $clause['operator'] ?? 'equals', $clause['comparisonValue'] ?? null)) {
                return false;
            }
        }

        return true;
    }

    private function compare(Condition $condition, mixed $actual, string $operator, mixed $expected): bool
    {
        if ($actual === null) {
            return false;
        }

        $comparison = ComparisonOperator::from($operator);
        $normalizedExpected = $this->normalizeValue($condition, $expected);

        return match ($comparison) {
            ComparisonOperator::Equals => $actual === $normalizedExpected,
            ComparisonOperator::NotEquals => $actual !== $normalizedExpected,
            ComparisonOperator::GreaterThan => $actual > $normalizedExpected,
            ComparisonOperator::GreaterOrEqual => $actual >= $normalizedExpected,
            ComparisonOperator::LessThan => $actual < $normalizedExpected,
            ComparisonOperator::LessOrEqual => $actual <= $normalizedExpected,
            ComparisonOperator::Contains => str_contains(mb_strtolower((string) $actual), mb_strtolower((string) $normalizedExpected)),
            ComparisonOperator::InSet => in_array($actual, array_map(fn (string $item): mixed => $this->normalizeValue($condition, trim($item)), explode(',', (string) $expected)), true),
            ComparisonOperator::IsTrue => $actual === true,
            ComparisonOperator::IsFalse => $actual === false,
        };
    }

    private function normalizeValue(Condition $condition, mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        return match ($condition->getFieldType()) {
            ConditionFieldType::Number => (float) $value,
            ConditionFieldType::Boolean => filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? false,
            ConditionFieldType::Date => (new \DateTimeImmutable((string) $value))->format('Y-m-d'),
            default => trim((string) $value),
        };
    }
}
