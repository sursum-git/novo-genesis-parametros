<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Validation\SubscriberConnectionMessages;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueEntity(fields: ['subscriber', 'code'], errorPath: 'code', message: SubscriberConnectionMessages::UNIQUE_CODE)]
#[ORM\Entity]
#[ApiResource(
    operations: [new GetCollection(), new Get(), new Post(), new Patch(), new Delete()],
    normalizationContext: ['groups' => ['subscriber_connection:read']],
    denormalizationContext: ['groups' => ['subscriber_connection:write']]
)]
class SubscriberConnection
{
    public const TYPE_DATABASE = 'database';
    public const TYPE_API = 'api';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['subscriber_connection:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['subscriber_connection:read', 'subscriber_connection:write'])]
    private ?Subscriber $subscriber = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Groups(['subscriber_connection:read', 'subscriber_connection:write'])]
    private string $code = '';

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Groups(['subscriber_connection:read', 'subscriber_connection:write'])]
    private string $name = '';

    #[ORM\Column(length: 20)]
    #[Assert\Choice([self::TYPE_DATABASE, self::TYPE_API])]
    #[Groups(['subscriber_connection:read', 'subscriber_connection:write'])]
    private string $connectionType = self::TYPE_DATABASE;

    #[ORM\Column(length: 180, nullable: true)]
    #[Groups(['subscriber_connection:read', 'subscriber_connection:write'])]
    private ?string $host = null;

    #[ORM\Column(nullable: true)]
    #[Assert\Positive]
    #[Groups(['subscriber_connection:read', 'subscriber_connection:write'])]
    private ?int $port = null;

    #[ORM\Column(length: 120, nullable: true)]
    #[Groups(['subscriber_connection:read', 'subscriber_connection:write'])]
    private ?string $databaseName = null;

    #[ORM\Column(length: 80, nullable: true)]
    #[Groups(['subscriber_connection:read', 'subscriber_connection:write'])]
    private ?string $schemaName = 'param';

    #[ORM\Column(length: 120, nullable: true)]
    #[Groups(['subscriber_connection:read', 'subscriber_connection:write'])]
    private ?string $username = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['subscriber_connection:write'])]
    private ?string $passwordSecret = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['subscriber_connection:read', 'subscriber_connection:write'])]
    private ?string $apiBaseUrl = null;

    #[ORM\Column]
    #[Groups(['subscriber_connection:read', 'subscriber_connection:write'])]
    private bool $active = true;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['subscriber_connection:read', 'subscriber_connection:write'])]
    private \DateTimeImmutable $validFrom;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    #[Groups(['subscriber_connection:read', 'subscriber_connection:write'])]
    private ?\DateTimeImmutable $validUntil = null;

    public function __construct()
    {
        $this->validFrom = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getSubscriber(): ?Subscriber { return $this->subscriber; }
    public function setSubscriber(?Subscriber $subscriber): self { $this->subscriber = $subscriber; return $this; }
    public function getCode(): string { return $this->code; }
    public function setCode(string $code): self { $this->code = $code; return $this; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): self { $this->name = $name; return $this; }
    public function getConnectionType(): string { return $this->connectionType; }
    public function setConnectionType(string $connectionType): self { $this->connectionType = $connectionType; return $this; }
    public function getHost(): ?string { return $this->host; }
    public function setHost(?string $host): self { $this->host = $host; return $this; }
    public function getPort(): ?int { return $this->port; }
    public function setPort(int|string|null $port): self
    {
        $this->port = $port === null || $port === '' ? null : (int) $port;
        return $this;
    }
    public function getDatabaseName(): ?string { return $this->databaseName; }
    public function setDatabaseName(?string $databaseName): self { $this->databaseName = $databaseName; return $this; }
    public function getSchemaName(): ?string { return $this->schemaName; }
    public function setSchemaName(?string $schemaName): self { $this->schemaName = $schemaName; return $this; }
    public function getUsername(): ?string { return $this->username; }
    public function setUsername(?string $username): self { $this->username = $username; return $this; }
    public function setPasswordSecret(?string $passwordSecret): self { $this->passwordSecret = $passwordSecret; return $this; }
    public function getApiBaseUrl(): ?string { return $this->apiBaseUrl; }
    public function setApiBaseUrl(?string $apiBaseUrl): self { $this->apiBaseUrl = $apiBaseUrl; return $this; }
    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): self { $this->active = $active; return $this; }
    public function getValidFrom(): \DateTimeImmutable { return $this->validFrom; }
    public function setValidFrom(\DateTimeImmutable|string|null $validFrom): self
    {
        $this->validFrom = is_string($validFrom) ? new \DateTimeImmutable($validFrom) : ($validFrom ?? new \DateTimeImmutable());
        return $this;
    }
    public function getValidUntil(): ?\DateTimeImmutable { return $this->validUntil; }
    public function setValidUntil(\DateTimeImmutable|string|null $validUntil): self
    {
        $this->validUntil = is_string($validUntil) ? new \DateTimeImmutable($validUntil) : $validUntil;
        return $this;
    }
}
