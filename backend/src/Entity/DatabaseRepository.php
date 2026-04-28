<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\State\DatabaseRepositoryDeleteProcessor;
use App\Validation\DatabaseRepositoryMessages;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[UniqueEntity(fields: ['code'], errorPath: 'code', message: DatabaseRepositoryMessages::UNIQUE_CODE)]
#[ORM\Entity]
#[ApiResource(
    operations: [new GetCollection(), new Get(), new Post(), new Patch(), new Delete(processor: DatabaseRepositoryDeleteProcessor::class)],
    normalizationContext: ['groups' => ['db_repository:read']],
    denormalizationContext: ['groups' => ['db_repository:write']]
)]
class DatabaseRepository extends RepositoryConnection
{
    #[ORM\Column(length: 60)]
    #[Groups(['db_repository:read', 'db_repository:write'])]
    private string $driver = 'pdo_mysql';

    #[ORM\Column(length: 180)]
    #[Groups(['db_repository:read', 'db_repository:write'])]
    private string $host = 'localhost';

    #[ORM\Column(nullable: true)]
    #[Groups(['db_repository:read', 'db_repository:write'])]
    private ?int $port = null;

    #[ORM\Column(length: 180)]
    #[Groups(['db_repository:read', 'db_repository:write'])]
    private string $databaseName = '';

    #[ORM\Column(length: 180, nullable: true)]
    #[Groups(['db_repository:read', 'db_repository:write'])]
    private ?string $schemaName = null;

    #[ORM\Column(length: 180, nullable: true)]
    #[Groups(['db_repository:read', 'db_repository:write'])]
    private ?string $username = null;

    #[ORM\Column(length: 180, nullable: true)]
    #[Groups(['db_repository:read', 'db_repository:write'])]
    private ?string $password = null;

    public function getDriver(): string { return $this->driver; }
    public function setDriver(string $driver): self { $this->driver = $driver; return $this; }
    public function getHost(): string { return $this->host; }
    public function setHost(string $host): self { $this->host = $host; return $this; }
    public function getPort(): ?int { return $this->port; }
    public function setPort(?int $port): self { $this->port = $port; return $this; }
    public function getDatabaseName(): string { return $this->databaseName; }
    public function setDatabaseName(string $databaseName): self { $this->databaseName = $databaseName; return $this; }
    public function getSchemaName(): ?string { return $this->schemaName; }
    public function setSchemaName(?string $schemaName): self { $this->schemaName = $schemaName; return $this; }
    public function getUsername(): ?string { return $this->username; }
    public function setUsername(?string $username): self { $this->username = $username; return $this; }
    public function getPassword(): ?string { return $this->password; }
    public function setPassword(?string $password): self { $this->password = $password; return $this; }
}
