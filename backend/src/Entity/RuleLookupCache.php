<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'rule_lookup_cache')]
#[ORM\Index(fields: ['parameterId', 'filterHash', 'expired'], name: 'idx_rule_lookup_cache_hash')]
#[ORM\Index(fields: ['parameterId', 'expired'], name: 'idx_rule_lookup_cache_parameter')]
class RuleLookupCache
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private int $parameterId = 0;

    #[ORM\Column(length: 64)]
    private string $filterHash = '';

    #[ORM\Column(type: 'text')]
    private string $filterText = '';

    #[ORM\Column(nullable: true)]
    private ?int $ruleId = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $expiresAt = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $expirationReason = null;

    #[ORM\Column]
    private bool $expired = false;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }
}
