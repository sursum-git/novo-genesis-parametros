<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Index(fields: ['subscriber', 'status', 'createdAt'], name: 'idx_sync_pending_subscriber_status')]
#[ORM\Index(fields: ['parameter', 'status'], name: 'idx_sync_pending_parameter_status')]
#[ApiResource(
    operations: [new GetCollection(), new Get(), new Post(), new Patch(), new Delete()],
    normalizationContext: ['groups' => ['sync_pending:read']],
    denormalizationContext: ['groups' => ['sync_pending:write']]
)]
class SynchronizationPending
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_AWAITING_ACCEPTANCE = 'awaiting_acceptance';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_APPLIED = 'applied';
    public const STATUS_ERROR = 'error';
    public const STATUS_CANCELED = 'canceled';

    public const OPERATION_CREATE = 'create';
    public const OPERATION_UPDATE = 'update';
    public const OPERATION_DELETE = 'delete';
    public const OPERATION_EXPIRE = 'expire';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['sync_pending:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['sync_pending:read', 'sync_pending:write'])]
    private ?Subscriber $subscriber = null;

    #[ORM\ManyToOne]
    #[Groups(['sync_pending:read', 'sync_pending:write'])]
    private ?SynchronizationPolicy $policy = null;

    #[ORM\ManyToOne]
    #[Groups(['sync_pending:read', 'sync_pending:write'])]
    private ?Parameter $parameter = null;

    #[ORM\ManyToOne]
    #[Groups(['sync_pending:read', 'sync_pending:write'])]
    private ?ParameterStructureVersion $structureVersion = null;

    #[ORM\ManyToOne]
    #[Groups(['sync_pending:read', 'sync_pending:write'])]
    private ?DecisionRule $rule = null;

    #[ORM\Column(length: 30)]
    #[Assert\Choice([self::STATUS_PENDING, self::STATUS_AWAITING_ACCEPTANCE, self::STATUS_ACCEPTED, self::STATUS_REJECTED, self::STATUS_APPLIED, self::STATUS_ERROR, self::STATUS_CANCELED])]
    #[Groups(['sync_pending:read', 'sync_pending:write'])]
    private string $status = self::STATUS_PENDING;

    #[ORM\Column(length: 20)]
    #[Assert\Choice([self::OPERATION_CREATE, self::OPERATION_UPDATE, self::OPERATION_DELETE, self::OPERATION_EXPIRE])]
    #[Groups(['sync_pending:read', 'sync_pending:write'])]
    private string $operation = self::OPERATION_UPDATE;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    #[Groups(['sync_pending:read', 'sync_pending:write'])]
    private string $sourceObjectType = '';

    #[ORM\Column(nullable: true)]
    #[Assert\Positive]
    #[Groups(['sync_pending:read', 'sync_pending:write'])]
    private ?int $sourceObjectId = null;

    #[ORM\Column(type: 'json')]
    #[Groups(['sync_pending:read', 'sync_pending:write'])]
    private array $payload = [];

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['sync_pending:read'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    #[Groups(['sync_pending:read', 'sync_pending:write'])]
    private ?\DateTimeImmutable $acceptedAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    #[Groups(['sync_pending:read', 'sync_pending:write'])]
    private ?\DateTimeImmutable $appliedAt = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['sync_pending:read', 'sync_pending:write'])]
    private ?string $errorMessage = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getSubscriber(): ?Subscriber { return $this->subscriber; }
    public function setSubscriber(?Subscriber $subscriber): self { $this->subscriber = $subscriber; return $this; }
    public function getPolicy(): ?SynchronizationPolicy { return $this->policy; }
    public function setPolicy(?SynchronizationPolicy $policy): self { $this->policy = $policy; return $this; }
    public function getParameter(): ?Parameter { return $this->parameter; }
    public function setParameter(?Parameter $parameter): self { $this->parameter = $parameter; return $this; }
    public function getStructureVersion(): ?ParameterStructureVersion { return $this->structureVersion; }
    public function setStructureVersion(?ParameterStructureVersion $structureVersion): self { $this->structureVersion = $structureVersion; return $this; }
    public function getRule(): ?DecisionRule { return $this->rule; }
    public function setRule(?DecisionRule $rule): self { $this->rule = $rule; return $this; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): self { $this->status = $status; return $this; }
    public function getOperation(): string { return $this->operation; }
    public function setOperation(string $operation): self { $this->operation = $operation; return $this; }
    public function getSourceObjectType(): string { return $this->sourceObjectType; }
    public function setSourceObjectType(string $sourceObjectType): self { $this->sourceObjectType = $sourceObjectType; return $this; }
    public function getSourceObjectId(): ?int { return $this->sourceObjectId; }
    public function setSourceObjectId(int|string|null $sourceObjectId): self
    {
        $this->sourceObjectId = $sourceObjectId === null || $sourceObjectId === '' ? null : (int) $sourceObjectId;
        return $this;
    }
    public function getPayload(): array { return $this->payload; }
    public function setPayload(array $payload): self { $this->payload = $payload; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getAcceptedAt(): ?\DateTimeImmutable { return $this->acceptedAt; }
    public function setAcceptedAt(\DateTimeImmutable|string|null $acceptedAt): self
    {
        $this->acceptedAt = is_string($acceptedAt) ? new \DateTimeImmutable($acceptedAt) : $acceptedAt;
        return $this;
    }
    public function getAppliedAt(): ?\DateTimeImmutable { return $this->appliedAt; }
    public function setAppliedAt(\DateTimeImmutable|string|null $appliedAt): self
    {
        $this->appliedAt = is_string($appliedAt) ? new \DateTimeImmutable($appliedAt) : $appliedAt;
        return $this;
    }
    public function getErrorMessage(): ?string { return $this->errorMessage; }
    public function setErrorMessage(?string $errorMessage): self { $this->errorMessage = $errorMessage; return $this; }
}
