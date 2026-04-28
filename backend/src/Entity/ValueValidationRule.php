<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\ValueValidationRuleRepository;
use App\State\ValueValidationRulePersistProcessor;
use App\Validation\ValueValidationRuleMessages;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[UniqueEntity(fields: ['parameter', 'code'], errorPath: 'code', message: ValueValidationRuleMessages::UNIQUE_CODE)]
#[ORM\Entity(repositoryClass: ValueValidationRuleRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(processor: ValueValidationRulePersistProcessor::class),
        new Patch(processor: ValueValidationRulePersistProcessor::class),
        new Delete(),
    ],
    normalizationContext: ['groups' => ['value_validation_rule:read']],
    denormalizationContext: ['groups' => ['value_validation_rule:write']]
)]
class ValueValidationRule
{
    public const TARGET_CONDITION = 'condition';
    public const TARGET_RESULT = 'result';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['value_validation_rule:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['value_validation_rule:read', 'value_validation_rule:write'])]
    private ?Parameter $parameter = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Groups(['value_validation_rule:read', 'value_validation_rule:write'])]
    private string $code = '';

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Groups(['value_validation_rule:read', 'value_validation_rule:write'])]
    private string $name = '';

    #[ORM\Column]
    #[Groups(['value_validation_rule:read', 'value_validation_rule:write'])]
    private bool $active = true;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['value_validation_rule:read', 'value_validation_rule:write'])]
    private ?string $message = null;

    #[ORM\Column(type: 'json')]
    #[Groups(['value_validation_rule:read', 'value_validation_rule:write'])]
    private array $criteria = [];

    #[ORM\Column(length: 20)]
    #[Groups(['value_validation_rule:read', 'value_validation_rule:write'])]
    private string $targetType = self::TARGET_CONDITION;

    #[ORM\ManyToOne]
    #[Groups(['value_validation_rule:read', 'value_validation_rule:write'])]
    private ?Condition $targetCondition = null;

    #[ORM\ManyToOne]
    #[Groups(['value_validation_rule:read', 'value_validation_rule:write'])]
    private ?ResultField $targetResultField = null;

    #[ORM\Column(type: 'json')]
    #[Groups(['value_validation_rule:read', 'value_validation_rule:write'])]
    private array $allowedValues = [];

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['value_validation_rule:read', 'value_validation_rule:write'])]
    private ?string $description = null;

    public function getId(): ?int { return $this->id; }
    public function getParameter(): ?Parameter { return $this->parameter; }
    public function setParameter(?Parameter $parameter): self { $this->parameter = $parameter; return $this; }
    public function getCode(): string { return $this->code; }
    public function setCode(string $code): self { $this->code = $code; return $this; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): self { $this->name = $name; return $this; }
    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): self { $this->active = $active; return $this; }
    public function getMessage(): ?string { return $this->message; }
    public function setMessage(?string $message): self { $this->message = $message; return $this; }
    public function getCriteria(): array { return $this->criteria; }
    public function setCriteria(array $criteria): self { $this->criteria = array_values($criteria); return $this; }
    public function getTargetType(): string { return $this->targetType; }
    public function setTargetType(string $targetType): self { $this->targetType = $targetType; return $this; }
    public function getTargetCondition(): ?Condition { return $this->targetCondition; }
    public function setTargetCondition(?Condition $targetCondition): self { $this->targetCondition = $targetCondition; return $this; }
    public function getTargetResultField(): ?ResultField { return $this->targetResultField; }
    public function setTargetResultField(?ResultField $targetResultField): self { $this->targetResultField = $targetResultField; return $this; }
    public function getAllowedValues(): array { return $this->allowedValues; }
    public function setAllowedValues(array $allowedValues): self { $this->allowedValues = array_values($allowedValues); return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): self { $this->description = $description; return $this; }

    #[Assert\Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        if (!in_array($this->targetType, [self::TARGET_CONDITION, self::TARGET_RESULT], true)) {
            $context->buildViolation(ValueValidationRuleMessages::INVALID_TARGET_TYPE)
                ->atPath('targetType')
                ->addViolation();
        }

        if (self::TARGET_CONDITION === $this->targetType) {
            if (!$this->targetCondition instanceof Condition) {
                $context->buildViolation(ValueValidationRuleMessages::CONDITION_TARGET_REQUIRED)
                    ->atPath('targetCondition')
                    ->addViolation();
            }

            if ($this->targetResultField instanceof ResultField) {
                $context->buildViolation(ValueValidationRuleMessages::CONDITION_TARGET_NO_RESULT_FIELD)
                    ->atPath('targetResultField')
                    ->addViolation();
            }
        }

        if (self::TARGET_RESULT === $this->targetType) {
            if (!$this->targetResultField instanceof ResultField) {
                $context->buildViolation(ValueValidationRuleMessages::RESULT_FIELD_TARGET_REQUIRED)
                    ->atPath('targetResultField')
                    ->addViolation();
            }

            if ($this->targetCondition instanceof Condition) {
                $context->buildViolation(ValueValidationRuleMessages::RESULT_FIELD_TARGET_NO_CONDITION)
                    ->atPath('targetCondition')
                    ->addViolation();
            }
        }

        if ($this->targetCondition instanceof Condition && $this->targetCondition->getParameter()?->getId() !== $this->parameter?->getId()) {
            $context->buildViolation(ValueValidationRuleMessages::CONDITION_TARGET_SAME_PARAMETER)
                ->atPath('targetCondition')
                ->addViolation();
        }

        if ($this->targetResultField instanceof ResultField && $this->targetResultField->getParameter()?->getId() !== $this->parameter?->getId()) {
            $context->buildViolation(ValueValidationRuleMessages::RESULT_FIELD_TARGET_SAME_PARAMETER)
                ->atPath('targetResultField')
                ->addViolation();
        }

        if ([] === $this->criteria) {
            $context->buildViolation(ValueValidationRuleMessages::CRITERIA_REQUIRED)
                ->atPath('criteria')
                ->addViolation();
        }

        if ([] === $this->allowedValues) {
            $context->buildViolation(ValueValidationRuleMessages::ALLOWED_VALUES_REQUIRED)
                ->atPath('allowedValues')
                ->addViolation();
        }
    }
}
