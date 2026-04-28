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
use App\Enum\FieldSourceType;
use App\Repository\ResultFieldRepository;
use App\State\ResultFieldDeleteProcessor;
use App\State\ResultFieldPersistProcessor;
use App\Validation\ResultFieldMessages;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[UniqueEntity(fields: ['parameter', 'code'], errorPath: 'code', message: ResultFieldMessages::UNIQUE_CODE)]
#[ORM\Entity(repositoryClass: ResultFieldRepository::class)]
#[ApiResource(
    operations: [new GetCollection(), new Get(), new Post(processor: ResultFieldPersistProcessor::class), new Patch(processor: ResultFieldPersistProcessor::class), new Delete(processor: ResultFieldDeleteProcessor::class)],
    normalizationContext: ['groups' => ['result_field:read']],
    denormalizationContext: ['groups' => ['result_field:write']]
)]
class ResultField
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['result_field:read', 'outcome:read', 'evaluation:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['result_field:read', 'result_field:write'])]
    private ?Parameter $parameter = null;

    #[ORM\ManyToOne]
    #[Groups(['result_field:read', 'result_field:write'])]
    private ?ParameterStructureVersion $structureVersion = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Groups(['result_field:read', 'result_field:write', 'evaluation:read'])]
    private string $code = '';

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Groups(['result_field:read', 'result_field:write', 'evaluation:read'])]
    private string $name = '';

    #[ORM\Column(length: 20, enumType: ConditionFieldType::class)]
    #[Groups(['result_field:read', 'result_field:write'])]
    private ConditionFieldType $fieldType = ConditionFieldType::Text;

    #[ORM\Column(length: 20, enumType: FieldSourceType::class)]
    #[Groups(['result_field:read', 'result_field:write'])]
    private FieldSourceType $sourceType = FieldSourceType::Manual;

    #[ORM\ManyToOne]
    #[Groups(['result_field:read', 'result_field:write'])]
    private ?OptionList $optionList = null;

    #[ORM\ManyToOne]
    #[Groups(['result_field:read', 'result_field:write'])]
    private ?DataSource $dataSource = null;

    #[ORM\Column]
    #[Groups(['result_field:read', 'result_field:write'])]
    private bool $required = false;

    #[ORM\Column]
    #[Groups(['result_field:read', 'result_field:write', 'outcome:read', 'evaluation:read'])]
    private bool $multipleValues = false;

    #[ORM\Column(type: 'json')]
    #[Groups(['result_field:read', 'result_field:write'])]
    private array $options = [];

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['result_field:read', 'result_field:write'])]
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
    public function isRequired(): bool { return $this->required; }
    public function setRequired(bool $required): self { $this->required = $required; return $this; }
    public function isMultipleValues(): bool { return $this->multipleValues; }
    public function setMultipleValues(bool $multipleValues): self { $this->multipleValues = $multipleValues; return $this; }
    public function getOptions(): array { return $this->options; }
    public function setOptions(array $options): self { $this->options = array_values($options); return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): self { $this->description = $description; return $this; }

    #[Assert\Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        if (ConditionFieldType::Parameter === $this->fieldType) {
            $context->buildViolation(ResultFieldMessages::NOT_PARAMETER_TYPE)
                ->atPath('fieldType')
                ->addViolation();
        }

        if ($this->structureVersion instanceof ParameterStructureVersion && $this->structureVersion->getParameter() !== $this->parameter) {
            $context->buildViolation(ResultFieldMessages::STRUCTURE_VERSION_SAME_PARAMETER)
                ->atPath('structureVersion')
                ->addViolation();
        }
    }
}
