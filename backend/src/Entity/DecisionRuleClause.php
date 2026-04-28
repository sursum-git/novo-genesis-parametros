<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\ConditionFieldType;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Index(fields: ['rule'], name: 'idx_rule_clause_rule')]
#[ORM\Index(fields: ['rule', 'conditionId'], name: 'idx_rule_clause_rule_condition')]
#[ORM\Index(fields: ['conditionId'], name: 'idx_rule_clause_condition')]
#[ORM\Index(fields: ['conditionId', 'operator', 'valueText'], name: 'idx_rule_clause_text_lookup')]
#[ORM\Index(fields: ['conditionId', 'operator', 'valueNumber'], name: 'idx_rule_clause_number_lookup')]
#[ORM\Index(fields: ['conditionId', 'operator', 'valueBoolean'], name: 'idx_rule_clause_boolean_lookup')]
#[ORM\Index(fields: ['conditionId', 'operator', 'valueDate'], name: 'idx_rule_clause_date_lookup')]
#[ORM\Index(fields: ['conditionId', 'operator', 'valueRuleId'], name: 'idx_rule_clause_rule_lookup')]
class DecisionRuleClause
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'ruleClauses')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?DecisionRule $rule = null;

    #[ORM\Column]
    private int $conditionId = 0;

    #[ORM\Column(length: 40)]
    private string $operator = 'equals';

    #[ORM\Column(type: 'json', nullable: true)]
    private mixed $comparisonValue = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $valueText = null;

    #[ORM\Column(nullable: true)]
    private ?float $valueNumber = null;

    #[ORM\Column(nullable: true)]
    private ?bool $valueBoolean = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $valueDate = null;

    #[ORM\Column(nullable: true)]
    private ?int $valueRuleId = null;

    #[ORM\Column]
    private int $sortOrder = 0;

    public function getId(): ?int { return $this->id; }
    public function getRule(): ?DecisionRule { return $this->rule; }
    public function setRule(?DecisionRule $rule): self { $this->rule = $rule; return $this; }
    public function getConditionId(): int { return $this->conditionId; }
    public function setConditionId(int|string|null $conditionId): self
    {
        $this->conditionId = $conditionId === null || $conditionId === '' ? 0 : (int) $conditionId;
        return $this;
    }
    public function getOperator(): string { return $this->operator; }
    public function setOperator(string $operator): self { $this->operator = $operator ?: 'equals'; return $this; }
    public function getComparisonValue(): mixed { return $this->comparisonValue; }
    public function setComparisonValue(mixed $comparisonValue): self { $this->comparisonValue = $comparisonValue; return $this; }
    public function getValueText(): ?string { return $this->valueText; }
    public function setValueText(?string $valueText): self { $this->valueText = $valueText; return $this; }
    public function getValueNumber(): ?float { return $this->valueNumber; }
    public function setValueNumber(float|int|string|null $valueNumber): self
    {
        $this->valueNumber = $valueNumber === null || $valueNumber === '' ? null : (float) $valueNumber;
        return $this;
    }
    public function getValueBoolean(): ?bool { return $this->valueBoolean; }
    public function setValueBoolean(bool|string|int|null $valueBoolean): self
    {
        $this->valueBoolean = match (true) {
            null === $valueBoolean || '' === $valueBoolean => null,
            is_bool($valueBoolean) => $valueBoolean,
            default => filter_var($valueBoolean, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE),
        };
        return $this;
    }
    public function getValueDate(): ?\DateTimeImmutable { return $this->valueDate; }
    public function setValueDate(\DateTimeImmutable|string|null $valueDate): self
    {
        $this->valueDate = is_string($valueDate) && '' !== $valueDate ? new \DateTimeImmutable($valueDate) : $valueDate;
        return $this;
    }
    public function getValueRuleId(): ?int { return $this->valueRuleId; }
    public function setValueRuleId(int|string|null $valueRuleId): self
    {
        $this->valueRuleId = $valueRuleId === null || $valueRuleId === '' ? null : (int) $valueRuleId;
        return $this;
    }
    public function getSortOrder(): int { return $this->sortOrder; }
    public function setSortOrder(int|string|null $sortOrder): self
    {
        $this->sortOrder = $sortOrder === null || $sortOrder === '' ? 0 : (int) $sortOrder;
        return $this;
    }

    public function applyTypedComparisonValue(ConditionFieldType $fieldType): self
    {
        $this->valueText = null;
        $this->valueNumber = null;
        $this->valueBoolean = null;
        $this->valueDate = null;
        $this->valueRuleId = null;

        if (null === $this->comparisonValue || '' === $this->comparisonValue) {
            return $this;
        }

        if (is_array($this->comparisonValue)) {
            $this->valueText = implode(',', array_map(static fn (mixed $item): string => trim((string) $item), $this->comparisonValue));
            return $this;
        }

        $rawValue = trim((string) $this->comparisonValue);
        $this->valueText = $rawValue;

        match ($fieldType) {
            ConditionFieldType::Number => $this->valueNumber = (float) $this->comparisonValue,
            ConditionFieldType::Boolean => $this->valueBoolean = filter_var($this->comparisonValue, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE),
            ConditionFieldType::Date => $this->valueDate = new \DateTimeImmutable($rawValue),
            ConditionFieldType::Parameter => $this->valueRuleId = (int) $this->comparisonValue,
            default => null,
        };

        return $this;
    }

    /**
     * @return array{conditionId:int, operator:string, comparisonValue:mixed}
     */
    public function toArray(): array
    {
        return [
            'conditionId' => $this->conditionId,
            'operator' => $this->operator,
            'comparisonValue' => $this->comparisonValue,
        ];
    }
}
