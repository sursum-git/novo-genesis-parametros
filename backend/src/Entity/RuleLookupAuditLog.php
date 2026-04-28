<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\QueryParameter;
use App\State\RuleLookupAuditLogCollectionProvider;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity]
#[ORM\Table(name: 'rule_lookup_audit_log')]
#[ORM\Index(fields: ['parameterId', 'createdAt'], name: 'idx_rule_lookup_audit_parameter_created')]
#[ORM\Index(fields: ['ruleId', 'createdAt'], name: 'idx_rule_lookup_audit_rule_created')]
#[ORM\Index(fields: ['filterHash'], name: 'idx_rule_lookup_audit_filter_hash')]
#[ApiResource(
    operations: [
        new Get(),
        new GetCollection(
            provider: RuleLookupAuditLogCollectionProvider::class,
            parameters: [
                'parameterId' => new QueryParameter(schema: ['type' => 'integer', 'minimum' => 1]),
                'ruleId' => new QueryParameter(schema: ['type' => 'integer', 'minimum' => 1]),
                'limit' => new QueryParameter(schema: ['type' => 'integer', 'minimum' => 1, 'maximum' => 100]),
            ]
        ),
    ],
    normalizationContext: ['groups' => ['rule_lookup_audit:read']]
)]
class RuleLookupAuditLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['rule_lookup_audit:read'])]
    private ?int $id = null;

    #[ORM\Column]
    #[Groups(['rule_lookup_audit:read'])]
    private int $parameterId = 0;

    #[ORM\Column(length: 64, nullable: true)]
    #[Groups(['rule_lookup_audit:read'])]
    private ?string $filterHash = null;

    #[ORM\Column(type: 'text')]
    #[Groups(['rule_lookup_audit:read'])]
    private string $filterText = '';

    #[ORM\Column(nullable: true)]
    #[Groups(['rule_lookup_audit:read'])]
    private ?int $ruleId = null;

    #[ORM\Column(length: 30)]
    #[Groups(['rule_lookup_audit:read'])]
    private string $lookupSource = 'plpgsql';

    #[ORM\Column]
    #[Groups(['rule_lookup_audit:read'])]
    private bool $matched = false;

    #[ORM\Column(type: 'json')]
    #[Groups(['rule_lookup_audit:read'])]
    private array $details = [];

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['rule_lookup_audit:read'])]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getParameterId(): int { return $this->parameterId; }
    public function getFilterHash(): ?string { return $this->filterHash; }
    public function getFilterText(): string { return $this->filterText; }
    public function getRuleId(): ?int { return $this->ruleId; }
    public function getLookupSource(): string { return $this->lookupSource; }
    public function isMatched(): bool { return $this->matched; }
    public function getDetails(): array { return $this->details; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
