<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Validation\SystemTenantMessages;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Annotation\Context;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueEntity(fields: ['customCode'], errorPath: 'customCode', message: SystemTenantMessages::UNIQUE_CUSTOM_CODE)]
#[ORM\Entity]
#[ApiResource(
    operations: [new GetCollection(), new Get(), new Post(), new Patch()],
    normalizationContext: ['groups' => ['system_tenant:read']],
    denormalizationContext: ['groups' => ['system_tenant:write']]
)]
class SystemTenant
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['system_tenant:read', 'subscriber:read', 'subscriber_connection:read', 'sync_policy:read', 'sync_pending:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Groups(['system_tenant:read', 'system_tenant:write', 'subscriber:read', 'subscriber_connection:read', 'sync_policy:read', 'sync_pending:read'])]
    private string $name = '';

    #[ORM\Column(length: 100, unique: true)]
    #[Assert\NotBlank]
    #[Groups(['system_tenant:read', 'system_tenant:write', 'subscriber:read', 'subscriber_connection:read', 'sync_policy:read', 'sync_pending:read'])]
    private string $customCode = '';

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['system_tenant:read', 'system_tenant:write', 'subscriber:read'])]
    private ?string $description = null;

    #[ORM\Column(length: 120, nullable: true)]
    #[Groups(['system_tenant:read', 'system_tenant:write', 'subscriber:read'])]
    private ?string $segmentName = null;

    #[ORM\Column(length: 120, nullable: true)]
    #[Groups(['system_tenant:read', 'system_tenant:write', 'subscriber:read'])]
    private ?string $databaseName = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['system_tenant:read', 'system_tenant:write', 'subscriber:read'])]
    private ?string $databasePath = null;

    #[ORM\Column(length: 30)]
    #[Groups(['system_tenant:read', 'system_tenant:write', 'subscriber:read'])]
    private string $siStatus = self::STATUS_ACTIVE;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    #[Context(normalizationContext: [DateTimeNormalizer::FORMAT_KEY => 'Y-m-d'])]
    #[Context(denormalizationContext: [DateTimeNormalizer::FORMAT_KEY => 'Y-m-d'])]
    #[Groups(['system_tenant:read', 'system_tenant:write', 'subscriber:read'])]
    private ?\DateTimeImmutable $startDate = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    #[Context(normalizationContext: [DateTimeNormalizer::FORMAT_KEY => 'Y-m-d'])]
    #[Context(denormalizationContext: [DateTimeNormalizer::FORMAT_KEY => 'Y-m-d'])]
    #[Groups(['system_tenant:read', 'system_tenant:write', 'subscriber:read'])]
    private ?\DateTimeImmutable $endDate = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['system_tenant:read', 'system_tenant:write', 'subscriber:read'])]
    private ?int $systemTenantTemplateId = null;

    public function getId(): ?int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): self { $this->name = $name; return $this; }
    public function getCustomCode(): string { return $this->customCode; }
    public function setCustomCode(string $customCode): self { $this->customCode = $customCode; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): self { $this->description = $description; return $this; }
    public function getSegmentName(): ?string { return $this->segmentName; }
    public function setSegmentName(?string $segmentName): self { $this->segmentName = $segmentName; return $this; }
    public function getDatabaseName(): ?string { return $this->databaseName; }
    public function setDatabaseName(?string $databaseName): self { $this->databaseName = $databaseName; return $this; }
    public function getDatabasePath(): ?string { return $this->databasePath; }
    public function setDatabasePath(?string $databasePath): self { $this->databasePath = $databasePath; return $this; }
    public function getSiStatus(): string { return $this->siStatus; }
    public function setSiStatus(string $siStatus): self { $this->siStatus = $siStatus; return $this; }
    public function getStartDate(): ?\DateTimeImmutable { return $this->startDate; }
    public function setStartDate(?\DateTimeImmutable $startDate): self { $this->startDate = $startDate; return $this; }
    public function getEndDate(): ?\DateTimeImmutable { return $this->endDate; }
    public function setEndDate(?\DateTimeImmutable $endDate): self { $this->endDate = $endDate; return $this; }
    public function getSystemTenantTemplateId(): ?int { return $this->systemTenantTemplateId; }
    public function setSystemTenantTemplateId(int|string|null $systemTenantTemplateId): self
    {
        $this->systemTenantTemplateId = $systemTenantTemplateId === null || $systemTenantTemplateId === '' ? null : (int) $systemTenantTemplateId;
        return $this;
    }
}
