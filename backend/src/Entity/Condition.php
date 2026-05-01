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
use App\Enum\ConditionFieldType;
use App\Enum\FieldSourceType;
use App\Repository\ConditionRepository;
use App\State\ConditionCollectionProvider;
use App\State\ConditionDeleteProcessor;
use App\State\ConditionPersistProcessor;
use App\Validation\ConditionMessages;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[UniqueEntity(fields: ['parameter', 'code'], errorPath: 'code', message: ConditionMessages::UNIQUE_CODE)]
#[ORM\Entity(repositoryClass: ConditionRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(
            provider: ConditionCollectionProvider::class,
            parameters: [
                'parameterId' => new QueryParameter(
                    schema: ['type' => 'integer', 'minimum' => 1],
                    description: 'Filtra as condicoes pelo parametro informado.'
                ),
            ]
        ),
        new Get(),
        new Post(processor: ConditionPersistProcessor::class),
        new Patch(processor: ConditionPersistProcessor::class),
        new Delete(processor: ConditionDeleteProcessor::class),
    ],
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

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['condition:read', 'condition:write'])]
    private ?Parameter $parameter = null;

    #[ORM\ManyToOne]
    #[Groups(['condition:read', 'condition:write'])]
    private ?ParameterStructureVersion $structureVersion = null;

    #[ORM\Column(length: 100)]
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

    #[ORM\Column(length: 20, enumType: FieldSourceType::class)]
    #[Groups(['condition:read', 'condition:write'])]
    private FieldSourceType $sourceType = FieldSourceType::Manual;

    #[ORM\ManyToOne]
    #[Groups(['condition:read', 'condition:write'])]
    private ?OptionList $optionList = null;

    #[ORM\ManyToOne]
    #[Groups(['condition:read', 'condition:write'])]
    private ?DataSource $dataSource = null;

    #[ORM\ManyToOne]
    #[Groups(['condition:read', 'condition:write'])]
    private ?Parameter $referencedParameter = null;

    #[ORM\ManyToOne(targetEntity: self::class)]
    #[Groups(['condition:read', 'condition:write'])]
    private ?self $dependsOnCondition = null;

    #[ORM\Column]
    #[Groups(['condition:read', 'condition:write'])]
    private bool $required = false;

    #[ORM\Column]
    #[Groups(['condition:read', 'condition:write', 'rule:read', 'evaluation:read'])]
    private bool $multipleValues = false;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    #[Groups(['condition:read', 'condition:write'])]
    private int $weight = 0;

    #[ORM\Column(type: 'json')]
    #[Groups(['condition:read', 'condition:write'])]
    private array $options = [];

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['condition:read', 'condition:write'])]
    private ?string $description = null;

    public function getId(): ?int { return $this->id; }
    public function getParameter(): ?Parameter { return $this->parameter; }
    public function setParameter(?Parameter $parameter): self { $this->parameter = $parameter; return $this; }
    public function getStructureVersion(): ?ParameterStructureVersion { return $this->structureVersion; }
    public function setStructureVersion(?ParameterStructureVersion $structureVersion): self { $this->structureVersion = $structureVersion; return $this; }
    public function getCode(): string { return $this->code; }
    public function setCode(string $code): self { $this->code = $code; return $this; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): self { $this->name = $name; return $this; }
    public function getFieldType(): ConditionFieldType { return $this->fieldType; }
    public function setFieldType(ConditionFieldType|string $fieldType): self { $this->fieldType = is_string($fieldType) ? ConditionFieldType::from($fieldType) : $fieldType; return $this; }
    public function getSourceType(): FieldSourceType { return $this->sourceType; }
    public function setSourceType(FieldSourceType|string $sourceType): self { $this->sourceType = is_string($sourceType) ? FieldSourceType::from($sourceType) : $sourceType; return $this; }
    public function getOptionList(): ?OptionList { return $this->optionList; }
    public function setOptionList(?OptionList $optionList): self { $this->optionList = $optionList; return $this; }
    public function getDataSource(): ?DataSource { return $this->dataSource; }
    public function setDataSource(?DataSource $dataSource): self { $this->dataSource = $dataSource; return $this; }
    public function getReferencedParameter(): ?Parameter { return $this->referencedParameter; }
    public function setReferencedParameter(?Parameter $referencedParameter): self { $this->referencedParameter = $referencedParameter; return $this; }
    public function getDependsOnCondition(): ?self { return $this->dependsOnCondition; }
    public function setDependsOnCondition(?self $dependsOnCondition): self { $this->dependsOnCondition = $dependsOnCondition; return $this; }
    public function isRequired(): bool { return $this->required; }
    public function setRequired(bool $required): self { $this->required = $required; return $this; }
    public function isMultipleValues(): bool { return $this->multipleValues; }
    public function setMultipleValues(bool $multipleValues): self { $this->multipleValues = $multipleValues; return $this; }
    public function getWeight(): int { return $this->weight; }
    public function setWeight(int|string|null $weight): self
    {
        $this->weight = $weight === null || $weight === '' ? 0 : (int) $weight;
        return $this;
    }
    public function getOptions(): array { return $this->options; }
    public function setOptions(array $options): self { $this->options = array_values($options); return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): self { $this->description = $description; return $this; }

    #[Assert\Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        if (ConditionFieldType::Parameter === $this->fieldType) {
            if (!$this->referencedParameter instanceof Parameter) {
                $context->buildViolation(ConditionMessages::PARAMETER_REQUIRED)
                    ->atPath('referencedParameter')
                    ->addViolation();
            }

            if (FieldSourceType::Manual !== $this->sourceType) {
                $context->buildViolation(ConditionMessages::PARAMETER_SOURCE_MANUAL)
                    ->atPath('sourceType')
                    ->addViolation();
            }

            if (null !== $this->optionList) {
                $context->buildViolation(ConditionMessages::PARAMETER_NO_OPTION_LIST)
                    ->atPath('optionList')
                    ->addViolation();
            }

            if (null !== $this->dataSource) {
                $context->buildViolation(ConditionMessages::PARAMETER_NO_DATA_SOURCE)
                    ->atPath('dataSource')
                    ->addViolation();
            }

            if ($this->multipleValues) {
                $context->buildViolation(ConditionMessages::PARAMETER_NO_MULTIPLE_VALUES)
                    ->atPath('multipleValues')
                    ->addViolation();
            }

            if ([] !== $this->options) {
                $context->buildViolation(ConditionMessages::PARAMETER_NO_OPTIONS)
                    ->atPath('options')
                    ->addViolation();
            }

            return;
        }

        if (ConditionFieldType::Option === $this->fieldType) {
            if (FieldSourceType::List !== $this->sourceType) {
                $context->buildViolation(ConditionMessages::OPTION_SOURCE_LIST)
                    ->atPath('sourceType')
                    ->addViolation();
            }

            if (!$this->optionList instanceof OptionList) {
                $context->buildViolation(ConditionMessages::OPTION_LIST_REQUIRED)
                    ->atPath('optionList')
                    ->addViolation();
            }

            if (null !== $this->dataSource) {
                $context->buildViolation(ConditionMessages::OPTION_NO_DATA_SOURCE)
                    ->atPath('dataSource')
                    ->addViolation();
            }

            if ([] !== $this->options) {
                $context->buildViolation(ConditionMessages::OPTION_NO_OPTIONS)
                    ->atPath('options')
                    ->addViolation();
            }
        }

        if ($this->referencedParameter instanceof Parameter) {
            $context->buildViolation(ConditionMessages::REFERENCED_PARAMETER_ONLY_FOR_PARAMETER_TYPE)
                ->atPath('referencedParameter')
                ->addViolation();
        }

        if ($this->dependsOnCondition instanceof self) {
            if ($this->dependsOnCondition === $this) {
                $context->buildViolation(ConditionMessages::CANNOT_DEPEND_ON_ITSELF)
                    ->atPath('dependsOnCondition')
                    ->addViolation();
            }

            if ($this->dependsOnCondition->getParameter() !== $this->parameter) {
                $context->buildViolation(ConditionMessages::DEPENDENCY_SAME_PARAMETER)
                    ->atPath('dependsOnCondition')
                    ->addViolation();
            }
        }

        if ($this->structureVersion instanceof ParameterStructureVersion && $this->structureVersion->getParameter() !== $this->parameter) {
            $context->buildViolation(ConditionMessages::STRUCTURE_VERSION_SAME_PARAMETER)
                ->atPath('structureVersion')
                ->addViolation();
        }
    }
}
