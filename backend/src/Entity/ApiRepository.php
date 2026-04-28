<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\State\ApiRepositoryDeleteProcessor;
use App\Validation\ApiRepositoryMessages;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[UniqueEntity(fields: ['code'], errorPath: 'code', message: ApiRepositoryMessages::UNIQUE_CODE)]
#[ORM\Entity]
#[ApiResource(
    operations: [new GetCollection(), new Get(), new Post(), new Patch(), new Delete(processor: ApiRepositoryDeleteProcessor::class)],
    normalizationContext: ['groups' => ['api_repository:read']],
    denormalizationContext: ['groups' => ['api_repository:write']]
)]
class ApiRepository extends RepositoryConnection
{
    #[ORM\Column(length: 255)]
    #[Groups(['api_repository:read', 'api_repository:write'])]
    private string $baseUrl = '';

    #[ORM\Column(length: 40)]
    #[Groups(['api_repository:read', 'api_repository:write'])]
    private string $authType = 'none';

    #[ORM\Column(length: 180, nullable: true)]
    #[Groups(['api_repository:read', 'api_repository:write'])]
    private ?string $username = null;

    #[ORM\Column(length: 180, nullable: true)]
    #[Groups(['api_repository:read', 'api_repository:write'])]
    private ?string $password = null;

    #[ORM\Column(length: 500, nullable: true)]
    #[Groups(['api_repository:read', 'api_repository:write'])]
    private ?string $token = null;

    #[ORM\Column(type: 'json')]
    #[Groups(['api_repository:read', 'api_repository:write'])]
    private array $headers = [];

    public function getBaseUrl(): string { return $this->baseUrl; }
    public function setBaseUrl(string $baseUrl): self { $this->baseUrl = $baseUrl; return $this; }
    public function getAuthType(): string { return $this->authType; }
    public function setAuthType(string $authType): self { $this->authType = $authType; return $this; }
    public function getUsername(): ?string { return $this->username; }
    public function setUsername(?string $username): self { $this->username = $username; return $this; }
    public function getPassword(): ?string { return $this->password; }
    public function setPassword(?string $password): self { $this->password = $password; return $this; }
    public function getToken(): ?string { return $this->token; }
    public function setToken(?string $token): self { $this->token = $token; return $this; }
    public function getHeaders(): array { return $this->headers; }
    public function setHeaders(array $headers): self { $this->headers = array_values(array_filter(array_map('strval', $headers))); return $this; }
}
