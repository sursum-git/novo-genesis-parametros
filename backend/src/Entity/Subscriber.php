<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\State\SubscriberDeleteProcessor;
use App\State\SubscriberPersistProcessor;
use App\Validation\SubscriberMessages;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueEntity(fields: ['code'], message: SubscriberMessages::UNIQUE_CODE)]
#[ORM\Entity]
#[ApiResource(
    operations: [new GetCollection(), new Get(), new Post(processor: SubscriberPersistProcessor::class), new Patch(processor: SubscriberPersistProcessor::class), new Delete(processor: SubscriberDeleteProcessor::class)],
    normalizationContext: ['groups' => ['subscriber:read']],
    denormalizationContext: ['groups' => ['subscriber:write']]
)]
class Subscriber
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['subscriber:read', 'subscriber_connection:read', 'sync_policy:read', 'sync_pending:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    #[Assert\NotBlank]
    #[Groups(['subscriber:read', 'subscriber:write', 'subscriber_connection:read', 'sync_policy:read', 'sync_pending:read'])]
    private string $code = '';

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Groups(['subscriber:read', 'subscriber:write', 'subscriber_connection:read', 'sync_policy:read', 'sync_pending:read'])]
    private string $name = '';

    #[ORM\Column]
    #[Groups(['subscriber:read', 'subscriber:write'])]
    private bool $active = true;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['subscriber:read', 'subscriber:write'])]
    private ?string $description = null;

    #[ORM\ManyToOne]
    #[Groups(['subscriber:read', 'subscriber:write', 'subscriber_connection:read', 'sync_policy:read', 'sync_pending:read'])]
    private ?SystemTenant $systemTenant = null;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['subscriber:read'])]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getCode(): string { return $this->code; }
    public function setCode(string $code): self { $this->code = $code; return $this; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): self { $this->name = $name; return $this; }
    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): self { $this->active = $active; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): self { $this->description = $description; return $this; }
    public function getSystemTenant(): ?SystemTenant { return $this->systemTenant; }
    public function setSystemTenant(?SystemTenant $systemTenant): self { $this->systemTenant = $systemTenant; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    #[Groups(['subscriber:read', 'subscriber_connection:read', 'sync_policy:read', 'sync_pending:read'])]
    public function getTenantId(): ?int { return $this->systemTenant?->getId(); }

    #[Groups(['subscriber:read', 'subscriber_connection:read', 'sync_policy:read', 'sync_pending:read'])]
    public function getTenantCustomCode(): ?string { return $this->systemTenant?->getCustomCode(); }

    #[Groups(['subscriber:read', 'subscriber_connection:read', 'sync_policy:read', 'sync_pending:read'])]
    public function getTenantName(): ?string { return $this->systemTenant?->getName(); }
}
