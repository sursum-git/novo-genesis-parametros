<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Enum\ConditionFieldType;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ApiResource(
    operations: [new GetCollection(), new Get(), new Post(), new Patch(), new Delete()],
    normalizationContext: ['groups' => ['condition:read']],
    denormalizationContext: ['groups' => ['condition:write']]
)]
class Condition
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['condition:read', 'rule:read', 'evaluation:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    #[Assert\NotBlank]
    #[Groups(['condition:read', 'condition:write', 'evaluation:read'])]
    private string $code = '';

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Groups(['condition:read', 'condition:write', 'evaluation:read'])]
    private string $name = '';

    #[ORM\Column(length: 20, enumType: ConditionFieldType::class)]
    #[Groups(['condition:read', 'condition:write'])]
    private ConditionFieldType $fieldType = ConditionFieldType::Text;

    #[ORM\Column]
    #[Groups(['condition:read', 'condition:write'])]
    private bool $required = false;

    #[ORM\Column(type: 'json')]
    #[Groups(['condition:read', 'condition:write'])]
    private array $options = [];

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['condition:read', 'condition:write'])]
    private ?string $description = null;

    public function getId(): ?int { return $this->id; }
    public function getCode(): string { return $this->code; }
    public function setCode(string $code): self { $this->code = $code; return $this; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): self { $this->name = $name; return $this; }
    public function getFieldType(): ConditionFieldType { return $this->fieldType; }
    public function setFieldType(ConditionFieldType|string $fieldType): self { $this->fieldType = is_string($fieldType) ? ConditionFieldType::from($fieldType) : $fieldType; return $this; }
    public function isRequired(): bool { return $this->required; }
    public function setRequired(bool $required): self { $this->required = $required; return $this; }
    public function getOptions(): array { return $this->options; }
    public function setOptions(array $options): self { $this->options = array_values($options); return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): self { $this->description = $description; return $this; }
}
