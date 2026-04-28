<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use App\Dto\ResolveDecisionEvaluationInput;
use App\Repository\DecisionEvaluationRepository;
use App\State\ResolveDecisionEvaluationProcessor;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: DecisionEvaluationRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(
            uriTemplate: '/decision_evaluations/resolve',
            input: ResolveDecisionEvaluationInput::class,
            processor: ResolveDecisionEvaluationProcessor::class,
            output: self::class,
            name: 'resolve_decision_evaluation'
        ),
    ],
    normalizationContext: ['groups' => ['evaluation:read']]
)]
class DecisionEvaluation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['evaluation:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['evaluation:read'])]
    private ?Parameter $parameter = null;

    #[ORM\Column(type: 'json')]
    #[Groups(['evaluation:read'])]
    private array $inputValues = [];

    #[ORM\Column(type: 'json')]
    #[Groups(['evaluation:read'])]
    private array $outputValues = [];

    #[ORM\Column]
    #[Groups(['evaluation:read'])]
    private bool $matched = false;

    #[ORM\Column]
    #[Groups(['evaluation:read'])]
    private \DateTimeImmutable $matchedAt;

    #[ORM\ManyToOne]
    #[Groups(['evaluation:read'])]
    private ?DecisionRule $matchedRule = null;

    #[ORM\ManyToOne]
    #[Groups(['evaluation:read'])]
    private ?Outcome $matchedOutcome = null;

    #[ORM\Column(type: 'text')]
    #[Groups(['evaluation:read'])]
    private string $message = '';

    public function __construct()
    {
        $this->matchedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getParameter(): ?Parameter { return $this->parameter; }
    public function setParameter(?Parameter $parameter): self { $this->parameter = $parameter; return $this; }
    public function getInputValues(): array { return $this->inputValues; }
    public function setInputValues(array $inputValues): self { $this->inputValues = $inputValues; return $this; }
    public function getOutputValues(): array { return $this->outputValues; }
    public function setOutputValues(array $outputValues): self { $this->outputValues = $outputValues; return $this; }
    public function isMatched(): bool { return $this->matched; }
    public function setMatched(bool $matched): self { $this->matched = $matched; return $this; }
    public function getMatchedAt(): \DateTimeImmutable { return $this->matchedAt; }
    public function setMatchedAt(\DateTimeImmutable $matchedAt): self { $this->matchedAt = $matchedAt; return $this; }
    public function getMatchedRule(): ?DecisionRule { return $this->matchedRule; }
    public function setMatchedRule(?DecisionRule $matchedRule): self { $this->matchedRule = $matchedRule; return $this; }
    public function getMatchedOutcome(): ?Outcome { return $this->matchedOutcome; }
    public function setMatchedOutcome(?Outcome $matchedOutcome): self { $this->matchedOutcome = $matchedOutcome; return $this; }
    public function getMessage(): string { return $this->message; }
    public function setMessage(string $message): self { $this->message = $message; return $this; }

    #[Groups(['evaluation:read'])]
    public function getMatchedRuleId(): ?int
    {
        return $this->matchedRule?->getId();
    }

    #[Groups(['evaluation:read'])]
    public function getMatchedRuleName(): ?string
    {
        return $this->matchedRule?->getName();
    }

    #[Groups(['evaluation:read'])]
    public function getMatchedOutcomeId(): ?int
    {
        return $this->matchedOutcome?->getId();
    }

    #[Groups(['evaluation:read'])]
    public function getMatchedOutcomeName(): ?string
    {
        return $this->matchedOutcome?->getName();
    }

    #[Groups(['evaluation:read'])]
    public function getMatchedOutcomeCode(): ?string
    {
        return $this->matchedOutcome?->getCode();
    }
}
