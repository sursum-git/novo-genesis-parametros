<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\State\SynchronizationPolicyDeleteProcessor;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Index(fields: ['targetTable', 'validFrom', 'validUntil'], name: 'idx_sync_policy_target_validity')]
#[ORM\Index(fields: ['subscriber', 'targetTable', 'validFrom'], name: 'idx_sync_policy_subscriber_target')]
#[ApiResource(
    operations: [new GetCollection(), new Get(), new Post(), new Patch(), new Delete(processor: SynchronizationPolicyDeleteProcessor::class)],
    normalizationContext: ['groups' => ['sync_policy:read']],
    denormalizationContext: ['groups' => ['sync_policy:write']]
)]
class SynchronizationPolicy
{
    public const MODE_INDEPENDENT = 'independent';
    public const MODE_MANDATORY = 'mandatory';
    public const MODE_ACCEPTANCE = 'acceptance';
    public const MODE_OPTIONAL = 'optional';
    public const MODE_DISABLED = 'disabled';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['sync_policy:read', 'sync_pending:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    #[Groups(['sync_policy:read', 'sync_policy:write', 'sync_pending:read'])]
    private string $targetTable = '';

    #[ORM\Column(length: 30)]
    #[Assert\Choice([self::MODE_INDEPENDENT, self::MODE_MANDATORY, self::MODE_ACCEPTANCE, self::MODE_OPTIONAL, self::MODE_DISABLED])]
    #[Groups(['sync_policy:read', 'sync_policy:write', 'sync_pending:read'])]
    private string $mode = self::MODE_INDEPENDENT;

    #[ORM\ManyToOne]
    #[Groups(['sync_policy:read', 'sync_policy:write'])]
    private ?Subscriber $subscriber = null;

    #[ORM\ManyToOne]
    #[Groups(['sync_policy:read', 'sync_policy:write'])]
    private ?ParameterGroup $parameterGroup = null;

    #[ORM\Column(length: 80, nullable: true)]
    #[Groups(['sync_policy:read', 'sync_policy:write'])]
    private ?string $parameterType = null;

    #[ORM\ManyToOne]
    #[Groups(['sync_policy:read', 'sync_policy:write'])]
    private ?Parameter $parameter = null;

    #[ORM\Column]
    #[Groups(['sync_policy:read', 'sync_policy:write'])]
    private bool $requiresAcceptance = false;

    #[ORM\Column]
    #[Groups(['sync_policy:read', 'sync_policy:write'])]
    private bool $mandatory = false;

    #[ORM\Column]
    #[Groups(['sync_policy:read', 'sync_policy:write'])]
    private bool $active = true;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['sync_policy:read', 'sync_policy:write'])]
    private \DateTimeImmutable $validFrom;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    #[Groups(['sync_policy:read', 'sync_policy:write'])]
    private ?\DateTimeImmutable $validUntil = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['sync_policy:read', 'sync_policy:write'])]
    private ?string $description = null;

    public function __construct()
    {
        $this->validFrom = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getTargetTable(): string { return $this->targetTable; }
    public function setTargetTable(string $targetTable): self { $this->targetTable = $targetTable; return $this; }
    public function getMode(): string { return $this->mode; }
    public function setMode(string $mode): self { $this->mode = $mode; return $this; }
    public function getSubscriber(): ?Subscriber { return $this->subscriber; }
    public function setSubscriber(?Subscriber $subscriber): self { $this->subscriber = $subscriber; return $this; }
    public function getParameterGroup(): ?ParameterGroup { return $this->parameterGroup; }
    public function setParameterGroup(?ParameterGroup $parameterGroup): self { $this->parameterGroup = $parameterGroup; return $this; }
    public function getParameterType(): ?string { return $this->parameterType; }
    public function setParameterType(?string $parameterType): self { $this->parameterType = $parameterType; return $this; }
    public function getParameter(): ?Parameter { return $this->parameter; }
    public function setParameter(?Parameter $parameter): self { $this->parameter = $parameter; return $this; }
    public function isRequiresAcceptance(): bool { return $this->requiresAcceptance; }
    public function setRequiresAcceptance(bool $requiresAcceptance): self { $this->requiresAcceptance = $requiresAcceptance; return $this; }
    public function isMandatory(): bool { return $this->mandatory; }
    public function setMandatory(bool $mandatory): self { $this->mandatory = $mandatory; return $this; }
    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): self { $this->active = $active; return $this; }
    public function getValidFrom(): \DateTimeImmutable { return $this->validFrom; }
    public function setValidFrom(\DateTimeImmutable|string|null $validFrom): self
    {
        $this->validFrom = is_string($validFrom) ? new \DateTimeImmutable($validFrom) : ($validFrom ?? new \DateTimeImmutable());
        return $this;
    }
    public function getValidUntil(): ?\DateTimeImmutable { return $this->validUntil; }
    public function setValidUntil(\DateTimeImmutable|string|null $validUntil): self
    {
        $this->validUntil = is_string($validUntil) ? new \DateTimeImmutable($validUntil) : $validUntil;
        return $this;
    }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): self { $this->description = $description; return $this; }
}
