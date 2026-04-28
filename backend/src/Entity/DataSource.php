<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\DataSourceRepository;
use App\State\DataSourceDeleteProcessor;
use App\Validation\DataSourceMessages;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueEntity(fields: ['code'], errorPath: 'code', message: DataSourceMessages::UNIQUE_CODE)]
#[ORM\Entity(repositoryClass: DataSourceRepository::class)]
#[ApiResource(
    operations: [new GetCollection(), new Get(), new Post(), new Patch(), new Delete(processor: DataSourceDeleteProcessor::class)],
    normalizationContext: ['groups' => ['data_source:read']],
    denormalizationContext: ['groups' => ['data_source:write']]
)]
class DataSource
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['data_source:read', 'condition:read', 'result_field:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Groups(['data_source:read', 'data_source:write'])]
    private string $code = '';

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Groups(['data_source:read', 'data_source:write'])]
    private string $name = '';

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['data_source:read', 'data_source:write'])]
    private ?string $description = null;

    #[ORM\ManyToOne]
    #[Groups(['data_source:read', 'data_source:write'])]
    private ?DatabaseRepository $databaseRepository = null;

    #[ORM\ManyToOne]
    #[Groups(['data_source:read', 'data_source:write'])]
    private ?ApiRepository $apiRepository = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['data_source:read', 'data_source:write'])]
    private ?string $sqlQuery = null;

    #[ORM\Column(length: 180, nullable: true)]
    #[Groups(['data_source:read', 'data_source:write'])]
    private ?string $rootTag = null;

    #[ORM\Column(length: 180, nullable: true)]
    #[Groups(['data_source:read', 'data_source:write'])]
    private ?string $labelTag = null;

    #[ORM\Column(length: 180, nullable: true)]
    #[Groups(['data_source:read', 'data_source:write'])]
    private ?string $valueTag = null;

    #[ORM\Column(type: 'json')]
    #[Groups(['data_source:read', 'data_source:write'])]
    private array $extraTags = [];

    #[Groups(['data_source:read'])]
    public function getRepositoryType(): string
    {
        return $this->databaseRepository instanceof DatabaseRepository ? 'db' : ($this->apiRepository instanceof ApiRepository ? 'api' : '');
    }

    public function getId(): ?int { return $this->id; }
    public function getCode(): string { return $this->code; }
    public function setCode(string $code): self { $this->code = $code; return $this; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): self { $this->name = $name; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): self { $this->description = $description; return $this; }
    public function getDatabaseRepository(): ?DatabaseRepository { return $this->databaseRepository; }
    public function setDatabaseRepository(?DatabaseRepository $databaseRepository): self { $this->databaseRepository = $databaseRepository; return $this; }
    public function getApiRepository(): ?ApiRepository { return $this->apiRepository; }
    public function setApiRepository(?ApiRepository $apiRepository): self { $this->apiRepository = $apiRepository; return $this; }
    public function getSqlQuery(): ?string { return $this->sqlQuery; }
    public function setSqlQuery(?string $sqlQuery): self { $this->sqlQuery = $sqlQuery; return $this; }
    public function getRootTag(): ?string { return $this->rootTag; }
    public function setRootTag(?string $rootTag): self { $this->rootTag = $rootTag; return $this; }
    public function getLabelTag(): ?string { return $this->labelTag; }
    public function setLabelTag(?string $labelTag): self { $this->labelTag = $labelTag; return $this; }
    public function getValueTag(): ?string { return $this->valueTag; }
    public function setValueTag(?string $valueTag): self { $this->valueTag = $valueTag; return $this; }
    public function getExtraTags(): array { return $this->extraTags; }
    public function setExtraTags(array $extraTags): self { $this->extraTags = array_values(array_filter(array_map('strval', $extraTags))); return $this; }
}
