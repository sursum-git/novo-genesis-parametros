<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use App\Dto\ExpireDecisionRuleInput;
use App\Repository\DecisionRuleRepository;
use App\State\DecisionRuleDeleteProcessor;
use App\State\DecisionRuleCollectionProvider;
use App\State\ExpireDecisionRuleProcessor;
use App\State\DecisionRulePersistProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: DecisionRuleRepository::class)]
#[ORM\Index(fields: ['parameter', 'active', 'consideredPriority', 'calculatedPriority', 'validFrom', 'id'], name: 'idx_rule_lookup_order')]
#[ORM\Index(fields: ['parameter', 'validFrom'], name: 'idx_rule_valid_from_boundary')]
#[ORM\Index(fields: ['parameter', 'validUntil'], name: 'idx_rule_valid_until_boundary')]
#[ApiResource(
    operations: [
        new GetCollection(
            provider: DecisionRuleCollectionProvider::class,
            parameters: [
                'parameterId' => new QueryParameter(
                    schema: ['type' => 'integer', 'minimum' => 1],
                    description: 'Filtra as regras pelo parametro informado.'
                ),
                'withoutConditionId' => new QueryParameter(
                    schema: ['type' => 'integer', 'minimum' => 1],
                    description: 'Retorna apenas regras que nao possuem a condicao informada nas clausulas. Requer parameterId.'
                ),
            ]
        ),
        new Get(),
        new Post(processor: DecisionRulePersistProcessor::class),
        new Post(
            uriTemplate: '/decision_rules/{id}/expire',
            input: ExpireDecisionRuleInput::class,
            processor: ExpireDecisionRuleProcessor::class,
            output: self::class,
            status: 200,
            denormalizationContext: ['groups' => ['rule:expire']],
            name: 'expire_decision_rule'
        ),
        new Delete(processor: DecisionRuleDeleteProcessor::class),
    ],
    normalizationContext: ['groups' => ['rule:read']],
    denormalizationContext: ['groups' => ['rule:write']]
)]
class DecisionRule
{
    public function __construct()
    {
        $this->ruleClauses = new ArrayCollection();
    }

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['rule:read', 'evaluation:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['rule:read', 'rule:write'])]
    private ?Parameter $parameter = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Groups(['rule:read', 'rule:write', 'evaluation:read'])]
    private string $name = '';

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['rule:read', 'rule:write'])]
    private ?string $description = null;

    #[ORM\ManyToOne(targetEntity: self::class)]
    #[Groups(['rule:read', 'rule:write'])]
    private ?self $previousRule = null;

    #[ORM\Column(options: ['default' => 1])]
    #[Assert\Positive]
    #[Groups(['rule:read', 'rule:write', 'evaluation:read'])]
    private int $ruleVersion = 1;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['rule:read', 'rule:write'])]
    private ?string $changeReason = null;

    #[ORM\ManyToOne]
    #[Groups(['rule:read', 'rule:write', 'evaluation:read'])]
    private ?ParameterStructureVersion $structureVersion = null;

    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero]
    #[Groups(['rule:read', 'rule:write'])]
    private ?int $priority = null;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    #[Groups(['rule:read', 'evaluation:read'])]
    private int $calculatedPriority = 0;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    #[Groups(['rule:read', 'evaluation:read'])]
    private int $consideredPriority = 0;

    #[ORM\Column(options: ['default' => 0])]
    #[Assert\PositiveOrZero]
    #[Groups(['rule:read', 'evaluation:read'])]
    private int $specificConditionCount = 0;

    #[ORM\Column]
    #[Groups(['rule:read', 'rule:write'])]
    private bool $active = true;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Assert\NotNull]
    #[Groups(['rule:read', 'rule:write', 'evaluation:read'])]
    private ?\DateTimeImmutable $validFrom = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    #[Groups(['rule:read', 'rule:write', 'evaluation:read'])]
    private ?\DateTimeImmutable $validUntil = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['rule:read', 'rule:write', 'evaluation:read'])]
    private ?Outcome $outcome = null;

    /**
     * @var Collection<int, DecisionRuleClause>
     */
    #[ORM\OneToMany(mappedBy: 'rule', targetEntity: DecisionRuleClause::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['sortOrder' => 'ASC', 'id' => 'ASC'])]
    private Collection $ruleClauses;

    public function getId(): ?int { return $this->id; }
    public function getParameter(): ?Parameter { return $this->parameter; }
    public function setParameter(?Parameter $parameter): self { $this->parameter = $parameter; return $this; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): self { $this->name = $name; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): self { $this->description = $description; return $this; }
    public function getPreviousRule(): ?self { return $this->previousRule; }
    public function setPreviousRule(?self $previousRule): self { $this->previousRule = $previousRule; return $this; }
    public function getRuleVersion(): int { return $this->ruleVersion; }
    public function setRuleVersion(int|string|null $ruleVersion): self
    {
        $this->ruleVersion = $ruleVersion === null || $ruleVersion === '' ? 1 : (int) $ruleVersion;
        return $this;
    }
    public function getChangeReason(): ?string { return $this->changeReason; }
    public function setChangeReason(?string $changeReason): self { $this->changeReason = $changeReason; return $this; }
    public function getStructureVersion(): ?ParameterStructureVersion { return $this->structureVersion; }
    public function setStructureVersion(?ParameterStructureVersion $structureVersion): self { $this->structureVersion = $structureVersion; return $this; }
    public function getPriority(): ?int { return $this->priority; }
    public function setPriority(int|string|null $priority): self
    {
        $this->priority = $priority === null || $priority === '' ? null : (int) $priority;
        return $this;
    }
    public function getCalculatedPriority(): int { return $this->calculatedPriority; }
    public function setCalculatedPriority(int|string|null $calculatedPriority): self
    {
        $this->calculatedPriority = $calculatedPriority === null || $calculatedPriority === '' ? 0 : (int) $calculatedPriority;
        return $this;
    }
    public function getConsideredPriority(): int { return $this->consideredPriority; }
    public function setConsideredPriority(int|string|null $consideredPriority): self
    {
        $this->consideredPriority = $consideredPriority === null || $consideredPriority === '' ? 0 : (int) $consideredPriority;
        return $this;
    }
    public function getSpecificConditionCount(): int { return $this->specificConditionCount; }
    public function setSpecificConditionCount(int|string|null $specificConditionCount): self
    {
        $this->specificConditionCount = $specificConditionCount === null || $specificConditionCount === '' ? 0 : (int) $specificConditionCount;
        return $this;
    }
    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): self { $this->active = $active; return $this; }
    public function getValidFrom(): ?\DateTimeImmutable { return $this->validFrom; }
    public function setValidFrom(\DateTimeImmutable|string|null $validFrom): self
    {
        $this->validFrom = is_string($validFrom) ? new \DateTimeImmutable($validFrom) : $validFrom;
        return $this;
    }
    public function getValidUntil(): ?\DateTimeImmutable { return $this->validUntil; }
    public function setValidUntil(\DateTimeImmutable|string|null $validUntil): self
    {
        $this->validUntil = is_string($validUntil) ? new \DateTimeImmutable($validUntil) : $validUntil;
        return $this;
    }
    public function getOutcome(): ?Outcome { return $this->outcome; }
    public function setOutcome(?Outcome $outcome): self { $this->outcome = $outcome; return $this; }

    /**
     * @return array<int, array{conditionId:int, operator:string, comparisonValue:mixed}>
     */
    #[Groups(['rule:read', 'rule:write'])]
    public function getClauses(): array
    {
        return array_map(
            static fn (DecisionRuleClause $clause): array => $clause->toArray(),
            $this->ruleClauses->toArray()
        );
    }

    #[Groups(['rule:write'])]
    public function setClauses(array $clauses): self
    {
        foreach ($this->ruleClauses->toArray() as $clause) {
            $this->removeRuleClause($clause);
        }

        foreach (array_values($clauses) as $index => $clauseData) {
            if (!is_array($clauseData)) {
                continue;
            }

            $this->addRuleClause(
                (new DecisionRuleClause())
                    ->setConditionId($clauseData['conditionId'] ?? null)
                    ->setOperator((string) ($clauseData['operator'] ?? 'equals'))
                    ->setComparisonValue($clauseData['comparisonValue'] ?? null)
                    ->setSortOrder($index)
            );
        }

        return $this;
    }

    /**
     * @return Collection<int, DecisionRuleClause>
     */
    public function getRuleClauses(): Collection
    {
        return $this->ruleClauses;
    }

    public function addRuleClause(DecisionRuleClause $ruleClause): self
    {
        if (!$this->ruleClauses->contains($ruleClause)) {
            $this->ruleClauses->add($ruleClause);
            $ruleClause->setRule($this);
        }

        return $this;
    }

    public function removeRuleClause(DecisionRuleClause $ruleClause): self
    {
        if ($this->ruleClauses->removeElement($ruleClause) && $ruleClause->getRule() === $this) {
            $ruleClause->setRule(null);
        }

        return $this;
    }
}
