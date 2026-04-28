<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\State\ParameterStructureVersionPersistProcessor;
use App\Validation\ParameterStructureVersionMessages;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueEntity(fields: ['parameter', 'versionNumber'], errorPath: 'versionNumber', message: ParameterStructureVersionMessages::UNIQUE_VERSION_NUMBER)]
#[ORM\Entity]
#[ApiResource(
    operations: [new GetCollection(), new Get(), new Post(processor: ParameterStructureVersionPersistProcessor::class), new Patch(processor: ParameterStructureVersionPersistProcessor::class)],
    normalizationContext: ['groups' => ['parameter_structure_version:read']],
    denormalizationContext: ['groups' => ['parameter_structure_version:write']]
)]
class ParameterStructureVersion
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['parameter_structure_version:read', 'condition:read', 'result_field:read', 'rule:read', 'sync_pending:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['parameter_structure_version:read', 'parameter_structure_version:write'])]
    private ?Parameter $parameter = null;

    #[ORM\Column]
    #[Assert\Positive]
    #[Groups(['parameter_structure_version:read', 'parameter_structure_version:write', 'condition:read', 'result_field:read', 'rule:read'])]
    private int $versionNumber = 1;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Groups(['parameter_structure_version:read', 'parameter_structure_version:write', 'rule:read'])]
    private string $reason = '';

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['parameter_structure_version:read', 'parameter_structure_version:write'])]
    private ?string $description = null;

    #[ORM\Column]
    #[Groups(['parameter_structure_version:read', 'parameter_structure_version:write'])]
    private bool $active = true;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['parameter_structure_version:read'])]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getParameter(): ?Parameter { return $this->parameter; }
    public function setParameter(?Parameter $parameter): self { $this->parameter = $parameter; return $this; }
    public function getVersionNumber(): int { return $this->versionNumber; }
    public function setVersionNumber(int|string|null $versionNumber): self
    {
        $this->versionNumber = $versionNumber === null || $versionNumber === '' ? 1 : (int) $versionNumber;
        return $this;
    }
    public function getReason(): string { return $this->reason; }
    public function setReason(string $reason): self { $this->reason = $reason; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): self { $this->description = $description; return $this; }
    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): self { $this->active = $active; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
