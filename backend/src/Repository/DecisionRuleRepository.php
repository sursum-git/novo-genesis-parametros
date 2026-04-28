<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Condition;
use App\Entity\DecisionRule;
use App\Entity\Outcome;
use App\Entity\Parameter;
use App\Entity\SystemSetting;
use App\Enum\ConditionFieldType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DecisionRule>
 */
class DecisionRuleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DecisionRule::class);
    }

    public function usesCondition(Condition|int $condition): bool
    {
        $conditionId = $condition instanceof Condition ? (int) $condition->getId() : (int) $condition;

        return (int) $this->createQueryBuilder('rule')
            ->select('COUNT(clause.id)')
            ->join('rule.ruleClauses', 'clause')
            ->andWhere('clause.conditionId = :conditionId')
            ->setParameter('conditionId', $conditionId)
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }

    public function usesOutcome(Outcome $outcome): bool
    {
        return $this->count(['outcome' => $outcome]) > 0;
    }

    /**
     * @param array<int, int> $conditionIds
     */
    public function usesAnyConditionValue(array $conditionIds, string $value): bool
    {
        $conditionIds = array_values(array_unique(array_filter(array_map('intval', $conditionIds))));
        if ([] === $conditionIds) {
            return false;
        }

        $rules = $this->createQueryBuilder('rule')
            ->join('rule.ruleClauses', 'clause')
            ->addSelect('clause')
            ->andWhere('clause.conditionId IN (:conditionIds)')
            ->setParameter('conditionIds', $conditionIds)
            ->getQuery()
            ->getResult();

        foreach ($rules as $rule) {
            foreach ($rule->getRuleClauses() as $clause) {
                if (!in_array($clause->getConditionId(), $conditionIds, true)) {
                    continue;
                }

                if ($this->valueContains($clause->getComparisonValue(), $value)) {
                    return true;
                }
            }
        }

        return false;
    }

    public function existsByIdForParameter(int $id, Parameter|int $parameter): bool
    {
        $parameterId = $parameter instanceof Parameter ? (int) $parameter->getId() : (int) $parameter;

        return $this->count(['id' => $id, 'parameter' => $parameterId]) > 0;
    }

    /**
     * @return array<int, DecisionRule>
     */
    public function findAllOrdered(): array
    {
        return $this->createOrderedQueryBuilder()
            ->getQuery()
            ->getResult();
    }

    /**
     * @return array<int, DecisionRule>
     */
    public function findByParameterOrdered(Parameter|int $parameter): array
    {
        return $this->createOrderedQueryBuilder()
            ->andWhere('rule.parameter = :parameter')
            ->setParameter('parameter', $parameter instanceof Parameter ? (int) $parameter->getId() : (int) $parameter)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return array<int, DecisionRule>
     */
    public function findByParameterWithoutCondition(Parameter|int $parameter, Condition|int $condition): array
    {
        $parameterId = $parameter instanceof Parameter ? (int) $parameter->getId() : (int) $parameter;
        $conditionId = $condition instanceof Condition ? (int) $condition->getId() : (int) $condition;

        return $this->createOrderedQueryBuilder()
            ->leftJoin('rule.ruleClauses', 'filteredClause', 'WITH', 'filteredClause.conditionId = :conditionId')
            ->andWhere('rule.parameter = :parameter')
            ->andWhere('filteredClause.id IS NULL')
            ->setParameter('parameter', $parameterId)
            ->setParameter('conditionId', $conditionId)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return array<int, DecisionRule>
     */
    public function findActiveByParameterAt(Parameter $parameter, \DateTimeImmutable $moment): array
    {
        return $this->createOrderedQueryBuilder()
            ->andWhere('rule.parameter = :parameter')
            ->andWhere('rule.active = true')
            ->andWhere('rule.validFrom <= :moment')
            ->andWhere('rule.validUntil IS NULL OR rule.validUntil >= :moment')
            ->setParameter('parameter', $parameter)
            ->setParameter('moment', $moment)
            ->getQuery()
            ->getResult();
    }

    /**
     * @param array<int, Condition> $conditionsById
     * @param array<int, array{conditionId:int, conditionName:string, value:mixed}> $normalizedValues
     */
    public function findFirstMatchingActiveByParameterAt(Parameter $parameter, \DateTimeImmutable $moment, array $conditionsById, array $normalizedValues): ?DecisionRule
    {
        $connection = $this->getEntityManager()->getConnection();
        $parameterId = (int) $parameter->getId();
        $lookupPayload = $this->buildLookupPayload($conditionsById, $normalizedValues);
        $filterText = json_encode($lookupPayload, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
        $filterHash = hash('sha256', $parameterId . '|' . $filterText);

        $cacheEnabled = $this->isGlobalRuleLookupCacheEnabled() && $parameter->isRuleLookupCacheEnabled();
        $cachedRuleId = $cacheEnabled ? $this->findCachedLookupRuleId($parameterId, $filterHash, $moment) : null;
        if (null !== $cachedRuleId) {
            $cachedRule = $this->loadRuleById($cachedRuleId);
            if ($cachedRule instanceof DecisionRule) {
                $this->storeLookupAuditLog($parameterId, $filterHash, $filterText, $cachedRuleId, 'cache', $this->buildLookupAuditDetails(
                    'cache',
                    $cachedRule,
                    'Regra recuperada do cache de busca.'
                ));

                return $cachedRule;
            }

            $this->expireLookupCacheEntry($parameterId, $filterHash);
        }

        $functionRuleId = $this->executeFunctionLookup($parameterId, $moment, $filterText, $filterHash, true);
        if (null !== $functionRuleId) {
            $functionRule = $this->loadRuleById($functionRuleId);
            if (!$functionRule instanceof DecisionRule) {
                $this->expireLookupCacheEntry($parameterId, $filterHash);

                return null;
            }

            $this->storeLookupAuditLog($parameterId, $filterHash, $filterText, $functionRuleId, 'plpgsql', $this->buildLookupAuditDetails(
                'plpgsql',
                $functionRule,
                'Regra selecionada pela funcao PL/pgSQL.'
            ));
            if ($cacheEnabled) {
                $this->storeLookupCache($parameterId, $filterHash, $filterText, $functionRuleId, $moment);
            }

            return $functionRule;
        }

        $inputRows = [];
        $params = [
            'parameterId' => $parameterId,
            'moment' => $moment->format('Y-m-d H:i:s'),
        ];

        foreach ($lookupPayload as $index => $typed) {
            $prefix = 'input_' . $index;

            $params[$prefix . '_condition_id'] = $typed['condition_id'];
            $params[$prefix . '_text'] = $typed['value_text'];
            $params[$prefix . '_number'] = $typed['value_number'];
            $params[$prefix . '_boolean'] = $typed['value_boolean'];
            $params[$prefix . '_date'] = $typed['value_date'];
            $params[$prefix . '_rule_id'] = $typed['value_rule_id'];

            $inputRows[] = sprintf(
                '(CAST(:%1$s_condition_id AS integer), CAST(:%1$s_text AS text), CAST(:%1$s_number AS double precision), CAST(:%1$s_boolean AS boolean), CAST(:%1$s_date AS date), CAST(:%1$s_rule_id AS integer))',
                $prefix
            );
        }

        $inputSql = [] === $inputRows
            ? 'SELECT NULL::integer AS condition_id, NULL::text AS value_text, NULL::double precision AS value_number, NULL::boolean AS value_boolean, NULL::date AS value_date, NULL::integer AS value_rule_id WHERE FALSE'
            : 'VALUES ' . implode(', ', $inputRows);

        $matchSql = <<<'SQL'
CASE c.operator
    WHEN 'equals' THEN
        CASE
            WHEN c.value_number IS NOT NULL THEN i.value_number = c.value_number
            WHEN c.value_boolean IS NOT NULL THEN i.value_boolean = c.value_boolean
            WHEN c.value_date IS NOT NULL THEN i.value_date = c.value_date
            WHEN c.value_rule_id IS NOT NULL THEN i.value_rule_id = c.value_rule_id
            ELSE i.value_text = c.value_text
        END
    WHEN 'not_equals' THEN
        CASE
            WHEN c.value_number IS NOT NULL THEN i.value_number <> c.value_number
            WHEN c.value_boolean IS NOT NULL THEN i.value_boolean <> c.value_boolean
            WHEN c.value_date IS NOT NULL THEN i.value_date <> c.value_date
            WHEN c.value_rule_id IS NOT NULL THEN i.value_rule_id <> c.value_rule_id
            ELSE i.value_text <> c.value_text
        END
    WHEN 'greater_than' THEN
        CASE
            WHEN c.value_number IS NOT NULL THEN i.value_number > c.value_number
            WHEN c.value_date IS NOT NULL THEN i.value_date > c.value_date
            ELSE FALSE
        END
    WHEN 'greater_or_equal' THEN
        CASE
            WHEN c.value_number IS NOT NULL THEN i.value_number >= c.value_number
            WHEN c.value_date IS NOT NULL THEN i.value_date >= c.value_date
            ELSE FALSE
        END
    WHEN 'less_than' THEN
        CASE
            WHEN c.value_number IS NOT NULL THEN i.value_number < c.value_number
            WHEN c.value_date IS NOT NULL THEN i.value_date < c.value_date
            ELSE FALSE
        END
    WHEN 'less_or_equal' THEN
        CASE
            WHEN c.value_number IS NOT NULL THEN i.value_number <= c.value_number
            WHEN c.value_date IS NOT NULL THEN i.value_date <= c.value_date
            ELSE FALSE
        END
    WHEN 'contains' THEN
        i.value_text IS NOT NULL AND c.value_text IS NOT NULL AND POSITION(LOWER(c.value_text) IN LOWER(i.value_text)) > 0
    WHEN 'in_set' THEN
        i.value_text IS NOT NULL
        AND c.value_text IS NOT NULL
        AND EXISTS (
            SELECT 1
            FROM regexp_split_to_table(c.value_text, ',') AS expected(value)
            WHERE trim(expected.value) = i.value_text
        )
    WHEN 'is_true' THEN
        i.value_boolean IS TRUE
    WHEN 'is_false' THEN
        i.value_boolean IS FALSE
    ELSE FALSE
END
SQL;

        $sql = sprintf(
            <<<'SQL'
WITH input_values(condition_id, value_text, value_number, value_boolean, value_date, value_rule_id) AS (
    %s
)
SELECT r.id
FROM decision_rule r
WHERE r.parameter_id = :parameterId
  AND r.active = true
  AND r.valid_from <= :moment
  AND (r.valid_until IS NULL OR r.valid_until >= :moment)
  AND NOT EXISTS (
      SELECT 1
      FROM decision_rule_clause c
      LEFT JOIN input_values i ON i.condition_id = c.condition_id
      WHERE c.rule_id = r.id
        AND (i.condition_id IS NULL OR NOT (%s))
  )
  AND (
      r.specific_condition_count = 0
      OR (
          SELECT COUNT(DISTINCT c.condition_id)
          FROM decision_rule_clause c
          INNER JOIN input_values i ON i.condition_id = c.condition_id
          WHERE c.rule_id = r.id
            AND (%s)
      ) = r.specific_condition_count
  )
ORDER BY r.considered_priority DESC, r.calculated_priority DESC, r.valid_from DESC, r.id DESC
LIMIT 1
SQL,
            $inputSql,
            $matchSql,
            $matchSql
        );

        $ruleId = $connection->executeQuery($sql, $params)->fetchOne();
        if (false === $ruleId || null === $ruleId) {
            return null;
        }

        $this->storeLookupAuditLog($parameterId, $filterHash, $filterText, (int) $ruleId, 'sql_fallback', [
            'source' => 'sql_fallback',
            'matchedRuleId' => (int) $ruleId,
            'message' => 'Regra encontrada pelo SQL de contingencia apos a busca PL/pgSQL nao retornar regra.',
        ]);
        if ($cacheEnabled) {
            $this->storeLookupCache($parameterId, $filterHash, $filterText, (int) $ruleId, $moment);
        }

        return $this->loadRuleById((int) $ruleId);
    }

    /**
     * @param array<int, Condition> $conditionsById
     * @param array<int, array{conditionId:int, conditionName:string, value:mixed}> $normalizedValues
     */
    public function findFirstMatchingActiveByParameterAtUsingFunction(Parameter $parameter, \DateTimeImmutable $moment, array $conditionsById, array $normalizedValues): ?DecisionRule
    {
        $lookupPayload = $this->buildLookupPayload($conditionsById, $normalizedValues);
        $filterText = json_encode($lookupPayload, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
        $ruleId = $this->executeFunctionLookup((int) $parameter->getId(), $moment, $filterText, null, false);

        return null === $ruleId ? null : $this->loadRuleById($ruleId);
    }

    /**
     * @param array<int, Condition> $conditionsById
     * @param array<int, array{conditionId:int, conditionName:string, value:mixed}> $normalizedValues
     */
    public function findFirstMatchingActiveByParameterAtUsingSql(Parameter $parameter, \DateTimeImmutable $moment, array $conditionsById, array $normalizedValues): ?DecisionRule
    {
        $lookupPayload = $this->buildLookupPayload($conditionsById, $normalizedValues);
        $ruleId = $this->executeSqlLookup((int) $parameter->getId(), $moment, $lookupPayload);

        return null === $ruleId ? null : $this->loadRuleById($ruleId);
    }

    /**
     * @param array<int, array{condition_id:int, value_text:?string, value_number:?float, value_boolean:?bool, value_date:?string, value_rule_id:?int}> $lookupPayload
     */
    private function executeSqlLookup(int $parameterId, \DateTimeImmutable $moment, array $lookupPayload): ?int
    {
        $inputRows = [];
        $params = [
            'parameterId' => $parameterId,
            'moment' => $moment->format('Y-m-d H:i:s'),
        ];

        foreach ($lookupPayload as $index => $typed) {
            $prefix = 'input_' . $index;

            $params[$prefix . '_condition_id'] = $typed['condition_id'];
            $params[$prefix . '_text'] = $typed['value_text'];
            $params[$prefix . '_number'] = $typed['value_number'];
            $params[$prefix . '_boolean'] = $typed['value_boolean'];
            $params[$prefix . '_date'] = $typed['value_date'];
            $params[$prefix . '_rule_id'] = $typed['value_rule_id'];

            $inputRows[] = sprintf(
                '(CAST(:%1$s_condition_id AS integer), CAST(:%1$s_text AS text), CAST(:%1$s_number AS double precision), CAST(:%1$s_boolean AS boolean), CAST(:%1$s_date AS date), CAST(:%1$s_rule_id AS integer))',
                $prefix
            );
        }

        $inputSql = [] === $inputRows
            ? 'SELECT NULL::integer AS condition_id, NULL::text AS value_text, NULL::double precision AS value_number, NULL::boolean AS value_boolean, NULL::date AS value_date, NULL::integer AS value_rule_id WHERE FALSE'
            : 'VALUES ' . implode(', ', $inputRows);

        $matchSql = $this->matchSql();
        $sql = sprintf(
            <<<'SQL'
WITH input_values(condition_id, value_text, value_number, value_boolean, value_date, value_rule_id) AS (
    %s
)
SELECT r.id
FROM decision_rule r
WHERE r.parameter_id = :parameterId
  AND r.active = true
  AND r.valid_from <= :moment
  AND (r.valid_until IS NULL OR r.valid_until >= :moment)
  AND NOT EXISTS (
      SELECT 1
      FROM decision_rule_clause c
      LEFT JOIN input_values i ON i.condition_id = c.condition_id
      WHERE c.rule_id = r.id
        AND (i.condition_id IS NULL OR NOT (%s))
  )
  AND (
      r.specific_condition_count = 0
      OR (
          SELECT COUNT(DISTINCT c.condition_id)
          FROM decision_rule_clause c
          INNER JOIN input_values i ON i.condition_id = c.condition_id
          WHERE c.rule_id = r.id
            AND (%s)
      ) = r.specific_condition_count
  )
ORDER BY r.considered_priority DESC, r.calculated_priority DESC, r.valid_from DESC, r.id DESC
LIMIT 1
SQL,
            $inputSql,
            $matchSql,
            $matchSql
        );

        $ruleId = $this->getEntityManager()->getConnection()->executeQuery($sql, $params)->fetchOne();

        return false === $ruleId || null === $ruleId ? null : (int) $ruleId;
    }

    private function matchSql(): string
    {
        return <<<'SQL'
CASE c.operator
    WHEN 'equals' THEN
        CASE
            WHEN c.value_number IS NOT NULL THEN i.value_number = c.value_number
            WHEN c.value_boolean IS NOT NULL THEN i.value_boolean = c.value_boolean
            WHEN c.value_date IS NOT NULL THEN i.value_date = c.value_date
            WHEN c.value_rule_id IS NOT NULL THEN i.value_rule_id = c.value_rule_id
            ELSE i.value_text = c.value_text
        END
    WHEN 'not_equals' THEN
        CASE
            WHEN c.value_number IS NOT NULL THEN i.value_number <> c.value_number
            WHEN c.value_boolean IS NOT NULL THEN i.value_boolean <> c.value_boolean
            WHEN c.value_date IS NOT NULL THEN i.value_date <> c.value_date
            WHEN c.value_rule_id IS NOT NULL THEN i.value_rule_id <> c.value_rule_id
            ELSE i.value_text <> c.value_text
        END
    WHEN 'greater_than' THEN
        CASE
            WHEN c.value_number IS NOT NULL THEN i.value_number > c.value_number
            WHEN c.value_date IS NOT NULL THEN i.value_date > c.value_date
            ELSE FALSE
        END
    WHEN 'greater_or_equal' THEN
        CASE
            WHEN c.value_number IS NOT NULL THEN i.value_number >= c.value_number
            WHEN c.value_date IS NOT NULL THEN i.value_date >= c.value_date
            ELSE FALSE
        END
    WHEN 'less_than' THEN
        CASE
            WHEN c.value_number IS NOT NULL THEN i.value_number < c.value_number
            WHEN c.value_date IS NOT NULL THEN i.value_date < c.value_date
            ELSE FALSE
        END
    WHEN 'less_or_equal' THEN
        CASE
            WHEN c.value_number IS NOT NULL THEN i.value_number <= c.value_number
            WHEN c.value_date IS NOT NULL THEN i.value_date <= c.value_date
            ELSE FALSE
        END
    WHEN 'contains' THEN
        i.value_text IS NOT NULL AND c.value_text IS NOT NULL AND POSITION(LOWER(c.value_text) IN LOWER(i.value_text)) > 0
    WHEN 'in_set' THEN
        i.value_text IS NOT NULL
        AND c.value_text IS NOT NULL
        AND EXISTS (
            SELECT 1
            FROM regexp_split_to_table(c.value_text, ',') AS expected(value)
            WHERE trim(expected.value) = i.value_text
        )
    WHEN 'is_true' THEN
        i.value_boolean IS TRUE
    WHEN 'is_false' THEN
        i.value_boolean IS FALSE
    ELSE FALSE
END
SQL;
    }

    private function loadRuleById(int $ruleId): ?DecisionRule
    {
        return $this->createQueryBuilder('rule')
            ->leftJoin('rule.outcome', 'outcome')
            ->addSelect('outcome')
            ->andWhere('rule.id = :id')
            ->setParameter('id', $ruleId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @param array<int, Condition> $conditionsById
     * @param array<int, array{conditionId:int, conditionName:string, value:mixed}> $normalizedValues
     * @return array<int, array{condition_id:int, value_text:?string, value_number:?float, value_boolean:?bool, value_date:?string, value_rule_id:?int}>
     */
    private function buildLookupPayload(array $conditionsById, array $normalizedValues): array
    {
        ksort($normalizedValues);
        $payload = [];

        foreach ($normalizedValues as $entry) {
            $conditionId = (int) ($entry['conditionId'] ?? 0);
            $condition = $conditionsById[$conditionId] ?? null;
            if (!$condition instanceof Condition) {
                continue;
            }

            $typed = $this->buildTypedInputValue($condition->getFieldType(), $entry['value'] ?? null);
            $payload[] = [
                'condition_id' => $conditionId,
                'value_text' => $typed['text'],
                'value_number' => $typed['number'],
                'value_boolean' => $typed['boolean'],
                'value_date' => $typed['date'],
                'value_rule_id' => $typed['ruleId'],
            ];
        }

        return $payload;
    }

    private function executeFunctionLookup(int $parameterId, \DateTimeImmutable $moment, string $filterText, ?string $filterHash = null, bool $writeAudit = true): ?int
    {
        try {
            $ruleId = $this->getEntityManager()->getConnection()->executeQuery(
                'SELECT app_find_matching_decision_rule(:parameterId, :moment, CAST(:inputJson AS jsonb), :filterHash, :writeAudit)',
                [
                    'parameterId' => $parameterId,
                    'moment' => $moment->format('Y-m-d H:i:s'),
                    'inputJson' => $filterText,
                    'filterHash' => $filterHash,
                    'writeAudit' => $writeAudit ? 'true' : 'false',
                ]
            )->fetchOne();
        } catch (\Throwable) {
            return null;
        }

        return false === $ruleId || null === $ruleId ? null : (int) $ruleId;
    }

    /**
     * @param array<string, mixed> $details
     */
    private function storeLookupAuditLog(int $parameterId, ?string $filterHash, string $filterText, ?int $ruleId, string $source, array $details): void
    {
        try {
            $this->getEntityManager()->getConnection()->insert('rule_lookup_audit_log', [
                'parameter_id' => $parameterId,
                'filter_hash' => $filterHash,
                'filter_text' => $filterText,
                'rule_id' => $ruleId,
                'lookup_source' => $source,
                'matched' => null !== $ruleId ? 'true' : 'false',
                'details' => json_encode($details, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION),
                'created_at' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
            // Auditoria nao deve impedir nem degradar a busca se a tabela ainda nao existir.
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildLookupAuditDetails(string $source, DecisionRule $rule, string $message): array
    {
        return [
            'source' => $source,
            'matchedRuleId' => $rule->getId(),
            'matchedRuleName' => $rule->getName(),
            'consideredPriority' => $rule->getConsideredPriority(),
            'calculatedPriority' => $rule->getCalculatedPriority(),
            'specificConditionCount' => $rule->getSpecificConditionCount(),
            'validFrom' => $rule->getValidFrom()?->format(\DateTimeInterface::ATOM),
            'validUntil' => $rule->getValidUntil()?->format(\DateTimeInterface::ATOM),
            'selectionOrder' => 'considered_priority DESC, calculated_priority DESC, valid_from DESC, id DESC',
            'message' => $message,
        ];
    }

    private function findCachedLookupRuleId(int $parameterId, string $filterHash, \DateTimeImmutable $moment): ?int
    {
        try {
            $ruleId = $this->getEntityManager()->getConnection()->fetchOne(
                <<<'SQL'
SELECT rule_id
FROM rule_lookup_cache
WHERE parameter_id = :parameterId
  AND filter_hash = :filterHash
  AND expired = false
  AND (expires_at IS NULL OR expires_at > :moment)
ORDER BY id DESC
LIMIT 1
SQL,
                [
                    'parameterId' => $parameterId,
                    'filterHash' => $filterHash,
                    'moment' => $moment->format('Y-m-d H:i:s'),
                ]
            );
        } catch (\Throwable) {
            return null;
        }

        return false === $ruleId || null === $ruleId ? null : (int) $ruleId;
    }

    private function isGlobalRuleLookupCacheEnabled(): bool
    {
        try {
            $value = $this->getEntityManager()->getConnection()->fetchOne(
                'SELECT value FROM system_setting WHERE code = :code',
                ['code' => SystemSetting::RULE_LOOKUP_CACHE_ENABLED]
            );
        } catch (\Throwable) {
            return true;
        }

        if (false === $value || null === $value || '' === trim((string) $value)) {
            return true;
        }

        return !in_array(strtolower(trim((string) $value)), ['0', 'false', 'no', 'off', 'disabled', 'nao', 'não'], true);
    }

    private function storeLookupCache(int $parameterId, string $filterHash, string $filterText, int $ruleId, \DateTimeImmutable $moment): void
    {
        try {
            $connection = $this->getEntityManager()->getConnection();
            $createdAt = (new \DateTimeImmutable())->format('Y-m-d H:i:s');
            $expiresAt = $this->findNextRuleBoundary($parameterId, $moment);

            $connection->executeStatement(
                'UPDATE rule_lookup_cache SET expired = true, expires_at = :expiredAt, expiration_reason = :reason WHERE parameter_id = :parameterId AND filter_hash = :filterHash AND expired = false',
                [
                    'parameterId' => $parameterId,
                    'filterHash' => $filterHash,
                    'expiredAt' => $createdAt,
                    'reason' => 'substituicao por nova entrada de cache',
                ]
            );

            $connection->insert('rule_lookup_cache', [
                'parameter_id' => $parameterId,
                'filter_hash' => $filterHash,
                'filter_text' => $filterText,
                'rule_id' => $ruleId,
                'created_at' => $createdAt,
                'expires_at' => $expiresAt,
                'expiration_reason' => null,
                'expired' => 'false',
            ]);
        } catch (\Throwable) {
            // Cache e apenas otimizacao. A busca continua correta sem gravar cache.
        }
    }

    private function expireLookupCacheEntry(int $parameterId, string $filterHash): void
    {
        try {
            $this->getEntityManager()->getConnection()->executeStatement(
                'UPDATE rule_lookup_cache SET expired = true, expires_at = :expiredAt, expiration_reason = :reason WHERE parameter_id = :parameterId AND filter_hash = :filterHash AND expired = false',
                [
                    'parameterId' => $parameterId,
                    'filterHash' => $filterHash,
                    'expiredAt' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
                    'reason' => 'regra em cache nao existe mais',
                ]
            );
        } catch (\Throwable) {
        }
    }

    private function findNextRuleBoundary(int $parameterId, \DateTimeImmutable $moment): ?string
    {
        $boundary = $this->getEntityManager()->getConnection()->fetchOne(
            <<<'SQL'
SELECT MIN(boundary_at)
FROM (
    SELECT valid_from AS boundary_at
    FROM decision_rule
    WHERE parameter_id = :parameterId
      AND valid_from > :moment
    UNION ALL
    SELECT valid_until AS boundary_at
    FROM decision_rule
    WHERE parameter_id = :parameterId
      AND valid_until IS NOT NULL
      AND valid_until > :moment
) boundaries
SQL,
            [
                'parameterId' => $parameterId,
                'moment' => $moment->format('Y-m-d H:i:s'),
            ]
        );

        return false === $boundary || null === $boundary ? null : (string) $boundary;
    }

    /**
     * @return array{text:?string, number:?float, boolean:?bool, date:?string, ruleId:?int}
     */
    private function buildTypedInputValue(ConditionFieldType $fieldType, mixed $value): array
    {
        $typed = [
            'text' => null,
            'number' => null,
            'boolean' => null,
            'date' => null,
            'ruleId' => null,
        ];

        if (null === $value || '' === $value) {
            return $typed;
        }

        $typed['text'] = trim((string) $value);

        match ($fieldType) {
            ConditionFieldType::Number => $typed['number'] = (float) $value,
            ConditionFieldType::Boolean => $typed['boolean'] = (bool) $value,
            ConditionFieldType::Date => $typed['date'] = (string) $value,
            ConditionFieldType::Parameter => $typed['ruleId'] = (int) $value,
            default => null,
        };

        return $typed;
    }

    private function createOrderedQueryBuilder()
    {
        return $this->createQueryBuilder('rule')
            ->leftJoin('rule.ruleClauses', 'clause')
            ->addSelect('clause')
            ->orderBy('rule.consideredPriority', 'DESC')
            ->addOrderBy('rule.calculatedPriority', 'DESC')
            ->addOrderBy('rule.validFrom', 'DESC')
            ->addOrderBy('rule.id', 'DESC');
    }

    private function valueContains(mixed $actual, string $expected): bool
    {
        if (is_array($actual)) {
            foreach ($actual as $item) {
                if ($this->valueContains($item, $expected)) {
                    return true;
                }
            }

            return false;
        }

        return trim((string) $actual) === $expected;
    }
}
