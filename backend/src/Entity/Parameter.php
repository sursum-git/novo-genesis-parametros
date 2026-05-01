<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use App\Repository\ParameterRepository;
use App\State\ParameterDeleteProcessor;
use App\State\ParameterCollectionProvider;
use App\State\ParameterPersistProcessor;
use App\Validation\ParameterMessages;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Annotation\Context;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueEntity(fields: ['code'], message: ParameterMessages::UNIQUE_CODE)]
#[ORM\Entity(repositoryClass: ParameterRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(
            provider: ParameterCollectionProvider::class,
            parameters: [
                'includeDeactivated' => new QueryParameter(
                    schema: ['type' => 'boolean'],
                    description: 'Quando verdadeiro, inclui parametros com data de desativacao ja vencida.'
                ),
            ]
        ),
        new Get(),
        new Post(processor: ParameterPersistProcessor::class),
        new Patch(processor: ParameterPersistProcessor::class),
        new Delete(processor: ParameterDeleteProcessor::class),
    ],
    normalizationContext: ['groups' => ['parameter:read']],
    denormalizationContext: ['groups' => ['parameter:write']]
)]
class Parameter
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['parameter:read', 'condition:read', 'result_field:read', 'outcome:read', 'rule:read', 'evaluation:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    #[Assert\NotBlank]
    #[Groups(['parameter:read', 'parameter:write'])]
    private string $code = '';

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Groups(['parameter:read', 'parameter:write'])]
    private string $name = '';

    #[ORM\Column(length: 80, nullable: true)]
    #[Groups(['parameter:read', 'parameter:write', 'sync_policy:read', 'sync_pending:read'])]
    private ?string $parameterType = null;

    #[ORM\Column(options: ['default' => true])]
    #[Groups(['parameter:read', 'parameter:write'])]
    private bool $ruleLookupCacheEnabled = true;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['parameter:read', 'parameter:write'])]
    private ?string $description = null;

    #[ORM\ManyToOne]
    #[Groups(['parameter:read', 'parameter:write'])]
    private ?ParameterGroup $parameterGroup = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    #[Context(normalizationContext: [DateTimeNormalizer::FORMAT_KEY => 'Y-m-d'])]
    #[Context(denormalizationContext: [DateTimeNormalizer::FORMAT_KEY => 'Y-m-d'])]
    #[Groups(['parameter:read', 'parameter:write'])]
    private ?\DateTimeImmutable $deactivationDate = null;

    public function getId(): ?int { return $this->id; }
    public function getCode(): string { return $this->code; }
    public function setCode(string $code): self { $this->code = $code; return $this; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): self { $this->name = $name; return $this; }
    public function getParameterType(): ?string { return $this->parameterType; }
    public function setParameterType(?string $parameterType): self { $this->parameterType = $parameterType; return $this; }
    public function isRuleLookupCacheEnabled(): bool { return $this->ruleLookupCacheEnabled; }
    public function setRuleLookupCacheEnabled(bool $ruleLookupCacheEnabled): self { $this->ruleLookupCacheEnabled = $ruleLookupCacheEnabled; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): self { $this->description = $description; return $this; }
    public function getParameterGroup(): ?ParameterGroup { return $this->parameterGroup; }
    public function setParameterGroup(?ParameterGroup $parameterGroup): self { $this->parameterGroup = $parameterGroup; return $this; }
    #[Groups(['parameter:read'])]
    public function getGroupName(): ?string { return $this->parameterGroup?->getName(); }
    public function getDeactivationDate(): ?\DateTimeImmutable { return $this->deactivationDate; }
    public function setDeactivationDate(?\DateTimeImmutable $deactivationDate): self { $this->deactivationDate = $deactivationDate; return $this; }
}
