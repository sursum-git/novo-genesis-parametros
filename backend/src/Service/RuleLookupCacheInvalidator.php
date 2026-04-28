<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Parameter;
use Doctrine\DBAL\Connection;

class RuleLookupCacheInvalidator
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function invalidateParameter(Parameter|int|null $parameter, string $reason = 'invalidacao por alteracao relacionada ao parametro'): void
    {
        $parameterId = $parameter instanceof Parameter ? $parameter->getId() : $parameter;
        if (!$parameterId) {
            return;
        }

        try {
            $this->connection->executeStatement(
                'UPDATE rule_lookup_cache SET expired = true, expires_at = :expiredAt, expiration_reason = :reason WHERE parameter_id = :parameterId AND expired = false',
                [
                    'parameterId' => (int) $parameterId,
                    'expiredAt' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
                    'reason' => $reason,
                ]
            );
        } catch (\Throwable) {
            // O cache e uma otimizacao. Se a tabela ainda nao existir, a regra continua correta sem cache.
        }
    }

    public function invalidateAll(string $reason = 'invalidacao global do cache'): void
    {
        try {
            $this->connection->executeStatement(
                'UPDATE rule_lookup_cache SET expired = true, expires_at = :expiredAt, expiration_reason = :reason WHERE expired = false',
                [
                    'expiredAt' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
                    'reason' => $reason,
                ]
            );
        } catch (\Throwable) {
            // O cache e uma otimizacao. Se a tabela ainda nao existir, a regra continua correta sem cache.
        }
    }
}
