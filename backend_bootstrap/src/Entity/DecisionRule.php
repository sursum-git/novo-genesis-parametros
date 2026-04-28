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
#[ApiResource(
    operations: [new GetCollection(), new Get(), new Post(), new Patch(), new Delete()],
    normalizationContext: ['groups' => ['rule:read']],
    denormalizationContext: ['groups' => ['rule:write']]
)]
class DecisionRule
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['rule:read', 'evaluation:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Groups(['rule:read', 'rule:write', 'evaluation:read'])]
    private string $name = '';

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['rule:read', 'rule:write'])]
    private ?string $description = null;

    #[ORM\Column]
    #[Groups(['rule:read', 'rule:write'])]
    private int $priority = 0;

    #[ORM\Column]
    #[Groups(['rule:read', 'rule:write'])]
    private bool $active = true;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['rule:read', 'rule:write', 'evaluation:read'])]
    private ?Outcome $outcome = null;

    #[ORM\Column(type: 'json')]
    #[Groups(['rule:read', 'rule:write'])]
    private array $clauses = [];

    public function getId(): ?int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): self { $this->name = $name; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): self { $this->description = $description; return $this; }
    public function getPriority(): int { return $this->priority; }
    public function setPriority(int $priority): self { $this->priority = $priority; return $this; }
    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): self { $this->active = $active; return $this; }
    public function getOutcome(): ?Outcome { return $this->outcome; }
    public function setOutcome(?Outcome $outcome): self { $this->outcome = $outcome; return $this; }
    public function getClauses(): array { return $this->clauses; }
    public function setClauses(array $clauses): self { $this->clauses = array_values($clauses); return $this; }
}
