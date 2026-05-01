<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\State\SystemSettingPersistProcessor;
use App\Validation\SystemSettingMessages;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueEntity(fields: ['code'], message: SystemSettingMessages::UNIQUE_CODE)]
#[ORM\Entity]
#[ApiResource(
    operations: [new GetCollection(), new Get(), new Post(processor: SystemSettingPersistProcessor::class), new Patch(processor: SystemSettingPersistProcessor::class)],
    normalizationContext: ['groups' => ['system_setting:read']],
    denormalizationContext: ['groups' => ['system_setting:write']]
)]
class SystemSetting
{
    public const RULE_LOOKUP_CACHE_ENABLED = 'RULE_LOOKUP_CACHE_ENABLED';
    public const TENANT_SOURCE_MODE = 'TENANT_SOURCE_MODE';
    public const TENANT_FISCAL_DB_DSN = 'TENANT_FISCAL_DB_DSN';
    public const TENANT_FISCAL_DB_USER = 'TENANT_FISCAL_DB_USER';
    public const TENANT_FISCAL_DB_PASSWORD = 'TENANT_FISCAL_DB_PASSWORD';
    public const TENANT_API_LIST_URL = 'TENANT_API_LIST_URL';
    public const TENANT_API_FIND_URL = 'TENANT_API_FIND_URL';
    public const TENANT_API_HEADERS = 'TENANT_API_HEADERS';
    public const PARAMETER_DATABASE_ROLE = 'PARAMETER_DATABASE_ROLE';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['system_setting:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 120, unique: true)]
    #[Assert\NotBlank]
    #[Groups(['system_setting:read', 'system_setting:write'])]
    private string $code = '';

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Groups(['system_setting:read', 'system_setting:write'])]
    private string $name = '';

    #[ORM\Column(type: 'text')]
    #[Groups(['system_setting:read', 'system_setting:write'])]
    private string $value = '';

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['system_setting:read', 'system_setting:write'])]
    private ?string $description = null;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['system_setting:read'])]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getCode(): string { return $this->code; }
    public function setCode(string $code): self { $this->code = strtoupper(trim($code)); return $this; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): self { $this->name = $name; return $this; }
    public function getValue(): string { return $this->value; }
    public function setValue(string|bool|int|float|null $value): self { $this->value = true === $value ? 'true' : (false === $value ? 'false' : trim((string) $value)); return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): self { $this->description = $description; return $this; }
    public function getUpdatedAt(): \DateTimeImmutable { return $this->updatedAt; }
    public function touch(): self { $this->updatedAt = new \DateTimeImmutable(); return $this; }
}
