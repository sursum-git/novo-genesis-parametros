<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\OutcomeRepository;
use App\State\OutcomeDeleteProcessor;
use App\State\OutcomePersistProcessor;
use App\Validation\OutcomeMessages;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueEntity(fields: ['parameter', 'code'], errorPath: 'code', message: OutcomeMessages::UNIQUE_CODE)]
#[ORM\Entity(repositoryClass: OutcomeRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(processor: OutcomePersistProcessor::class),
        new Patch(processor: OutcomePersistProcessor::class),
        new Delete(processor: OutcomeDeleteProcessor::class),
    ],
    normalizationContext: ['groups' => ['outcome:read']],
    denormalizationContext: ['groups' => ['outcome:write']]
)]
class Outcome
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['outcome:read', 'rule:read', 'evaluation:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['outcome:read', 'outcome:write'])]
    private ?Parameter $parameter = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Groups(['outcome:read', 'outcome:write', 'evaluation:read'])]
    private string $code = '';

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Groups(['outcome:read', 'outcome:write', 'evaluation:read'])]
    private string $name = '';

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['outcome:read', 'outcome:write'])]
    private ?string $description = null;

    #[ORM\Column(type: 'json')]
    #[Groups(['outcome:read', 'outcome:write', 'evaluation:read'])]
    private array $resultValues = [];

    public function getId(): ?int { return $this->id; }
    public function getParameter(): ?Parameter { return $this->parameter; }
    public function setParameter(?Parameter $parameter): self { $this->parameter = $parameter; return $this; }
    public function getCode(): string { return $this->code; }
    public function setCode(string $code): self { $this->code = $code; return $this; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): self { $this->name = $name; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): self { $this->description = $description; return $this; }
    public function getResultValues(): array { return $this->resultValues; }
    public function setResultValues(array $resultValues): self { $this->resultValues = array_values($resultValues); return $this; }
}
