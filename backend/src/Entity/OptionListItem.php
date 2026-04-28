<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Validation\OptionListItemMessages;
use App\State\OptionListItemDeleteProcessor;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueEntity(fields: ['optionList', 'code'], message: OptionListItemMessages::UNIQUE_CODE)]
#[ORM\Entity]
#[ApiResource(
    operations: [new GetCollection(), new Get(), new Post(), new Patch(), new Delete(processor: OptionListItemDeleteProcessor::class)],
    normalizationContext: ['groups' => ['list_item:read']],
    denormalizationContext: ['groups' => ['list_item:write']]
)]
class OptionListItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['list:read', 'list_item:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['list_item:read', 'list_item:write'])]
    private ?OptionList $optionList = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Groups(['list_item:read', 'list_item:write'])]
    private string $code = '';

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Groups(['list_item:read', 'list_item:write'])]
    private string $label = '';

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Groups(['list_item:read', 'list_item:write'])]
    private string $value = '';

    #[ORM\Column(length: 180, nullable: true)]
    #[Groups(['list_item:read', 'list_item:write', 'list:read'])]
    private ?string $parentValue = null;

    #[ORM\Column]
    #[Groups(['list_item:read', 'list_item:write'])]
    private int $sortOrder = 0;

    #[ORM\Column]
    #[Groups(['list_item:read', 'list_item:write'])]
    private bool $active = true;

    public function getId(): ?int { return $this->id; }
    public function getOptionList(): ?OptionList { return $this->optionList; }
    public function setOptionList(?OptionList $optionList): self { $this->optionList = $optionList; return $this; }
    public function getCode(): string { return $this->code; }
    public function setCode(string $code): self { $this->code = $code; return $this; }
    public function getLabel(): string { return $this->label; }
    public function setLabel(string $label): self { $this->label = $label; return $this; }
    public function getValue(): string { return $this->value; }
    public function setValue(string $value): self { $this->value = $value; return $this; }
    public function getParentValue(): ?string { return $this->parentValue; }
    public function setParentValue(?string $parentValue): self
    {
        $parentValue = null === $parentValue ? null : trim($parentValue);
        $this->parentValue = '' === $parentValue ? null : $parentValue;
        return $this;
    }
    public function getSortOrder(): int { return $this->sortOrder; }
    public function setSortOrder(int $sortOrder): self { $this->sortOrder = $sortOrder; return $this; }
    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): self { $this->active = $active; return $this; }
}
