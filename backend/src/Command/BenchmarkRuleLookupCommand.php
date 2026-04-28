<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Condition;
use App\Entity\Parameter;
use App\Repository\ConditionRepository;
use App\Repository\DecisionRuleRepository;
use App\Repository\ParameterRepository;
use App\Service\RuleLookupDatabaseInstaller;
use App\Service\RuleEvaluationService;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:benchmark-rule-lookup',
    description: 'Cria massa de regras e mede a velocidade de busca da regra mais prioritaria.'
)]
final class BenchmarkRuleLookupCommand extends Command
{
    private const PARAMETER_CODE = 'BENCH_RULE_LOOKUP_30X30000';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ParameterRepository $parameterRepository,
        private readonly ConditionRepository $conditionRepository,
        private readonly DecisionRuleRepository $decisionRuleRepository,
        private readonly RuleEvaluationService $ruleEvaluationService,
        private readonly RuleLookupDatabaseInstaller $ruleLookupDatabaseInstaller,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('rules', null, InputOption::VALUE_REQUIRED, 'Quantidade de regras a gerar.', 30000)
            ->addOption('lookups', null, InputOption::VALUE_REQUIRED, 'Quantidade de buscas SQL a medir.', 200)
            ->addOption('miss-lookups', null, InputOption::VALUE_REQUIRED, 'Quantidade de buscas sem cache por estrategia.', 10)
            ->addOption('service-lookups', null, InputOption::VALUE_REQUIRED, 'Quantidade de resolucoes completas do service a medir.', 50)
            ->addOption('reuse', null, InputOption::VALUE_NONE, 'Reutiliza a massa existente se o parametro ja existir.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $rules = max(1, (int) $input->getOption('rules'));
        $lookups = max(1, (int) $input->getOption('lookups'));
        $missLookups = max(1, (int) $input->getOption('miss-lookups'));
        $serviceLookups = max(1, (int) $input->getOption('service-lookups'));
        $reuse = (bool) $input->getOption('reuse');
        $connection = $this->entityManager->getConnection();

        $this->ruleLookupDatabaseInstaller->install();

        $parameter = $this->parameterRepository->findOneBy(['code' => self::PARAMETER_CODE]);
        if (!$reuse || !$parameter instanceof Parameter) {
            $io->section('Gerando massa de benchmark');
            $this->recreateBenchmarkData($connection, $rules, $io);
            $this->entityManager->clear();
            $parameter = $this->parameterRepository->findOneBy(['code' => self::PARAMETER_CODE]);
        }

        if (!$parameter instanceof Parameter || null === $parameter->getId()) {
            $io->error('Nao foi possivel localizar o parametro de benchmark.');
            return Command::FAILURE;
        }

        $conditions = $this->conditionRepository->findByParameter($parameter);
        $conditionsById = [];
        $inputValues = [];
        $serviceValues = [];

        foreach ($conditions as $condition) {
            $conditionId = (int) $condition->getId();
            $value = $this->targetValueForConditionCode($condition->getCode());
            $conditionsById[$conditionId] = $condition;
            $inputValues[$conditionId] = [
                'conditionId' => $conditionId,
                'conditionName' => $condition->getName(),
                'value' => $value,
            ];
            $serviceValues[] = [
                'conditionId' => $conditionId,
                'value' => $value,
            ];
        }

        $io->section('Medindo busca');
        $this->invalidateBenchmarkCache($connection, (int) $parameter->getId());

        $sqlMissStart = hrtime(true);
        $sqlMissRuleId = null;
        for ($i = 0; $i < $missLookups; $i++) {
            $rule = $this->decisionRuleRepository->findFirstMatchingActiveByParameterAtUsingSql($parameter, new \DateTimeImmutable(), $conditionsById, $inputValues);
            $sqlMissRuleId = $rule?->getId();
        }
        $sqlMissElapsedMs = (hrtime(true) - $sqlMissStart) / 1_000_000;

        $functionMissStart = hrtime(true);
        $functionMissRuleId = null;
        for ($i = 0; $i < $missLookups; $i++) {
            $rule = $this->decisionRuleRepository->findFirstMatchingActiveByParameterAtUsingFunction($parameter, new \DateTimeImmutable(), $conditionsById, $inputValues);
            $functionMissRuleId = $rule?->getId();
        }
        $functionMissElapsedMs = (hrtime(true) - $functionMissStart) / 1_000_000;

        $this->invalidateBenchmarkCache($connection, (int) $parameter->getId());
        $coldStart = hrtime(true);
        $coldRule = $this->decisionRuleRepository->findFirstMatchingActiveByParameterAt($parameter, new \DateTimeImmutable(), $conditionsById, $inputValues);
        $coldElapsedMs = (hrtime(true) - $coldStart) / 1_000_000;

        $sqlStart = hrtime(true);
        $matchedRuleId = null;
        for ($i = 0; $i < $lookups; $i++) {
            $rule = $this->decisionRuleRepository->findFirstMatchingActiveByParameterAt($parameter, new \DateTimeImmutable(), $conditionsById, $inputValues);
            $matchedRuleId = $rule?->getId();
        }
        $sqlElapsedMs = (hrtime(true) - $sqlStart) / 1_000_000;

        for ($i = 0; $i < 3; $i++) {
            $this->ruleEvaluationService->resolve((int) $parameter->getId(), $serviceValues);
        }

        $serviceStart = hrtime(true);
        $serviceMatchedRuleId = null;
        for ($i = 0; $i < $serviceLookups; $i++) {
            $match = $this->ruleEvaluationService->resolve((int) $parameter->getId(), $serviceValues);
            $serviceMatchedRuleId = $match->rule?->getId();
        }
        $serviceElapsedMs = (hrtime(true) - $serviceStart) / 1_000_000;

        (new Table($output))
            ->setHeaders(['Metrica', 'Valor'])
            ->setRows([
                ['Parametro', self::PARAMETER_CODE],
                ['Condicoes', count($conditions)],
                ['Regras', number_format($rules, 0, ',', '.')],
                ['Buscas sem cache por estrategia', (string) $missLookups],
                ['Regra SQL sem cache', (string) ($sqlMissRuleId ?? 'nenhuma')],
                ['Media SQL sem cache', sprintf('%.3f ms', $sqlMissElapsedMs / $missLookups)],
                ['Regra PLpgSQL sem cache', (string) ($functionMissRuleId ?? 'nenhuma')],
                ['Media PLpgSQL sem cache', sprintf('%.3f ms', $functionMissElapsedMs / $missLookups)],
                ['Primeira busca padrao sem cache', sprintf('%.3f ms', $coldElapsedMs)],
                ['Regra padrao sem cache', (string) ($coldRule?->getId() ?? 'nenhuma')],
                ['Regra encontrada cache', (string) ($matchedRuleId ?? 'nenhuma')],
                ['Regra encontrada service', (string) ($serviceMatchedRuleId ?? 'nenhuma')],
                ['Buscas cache', (string) $lookups],
                ['Tempo total cache', sprintf('%.3f ms', $sqlElapsedMs)],
                ['Media cache', sprintf('%.3f ms', $sqlElapsedMs / $lookups)],
                ['Resolucoes service', (string) $serviceLookups],
                ['Tempo total service', sprintf('%.3f ms', $serviceElapsedMs)],
                ['Media service', sprintf('%.3f ms', $serviceElapsedMs / $serviceLookups)],
            ])
            ->render();

        return Command::SUCCESS;
    }

    private function invalidateBenchmarkCache(Connection $connection, int $parameterId): void
    {
        $connection->executeStatement(
            'UPDATE rule_lookup_cache SET expired = true, expires_at = :expiredAt WHERE parameter_id = :parameterId AND expired = false',
            [
                'parameterId' => $parameterId,
                'expiredAt' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
            ]
        );
    }

    private function recreateBenchmarkData(Connection $connection, int $rules, SymfonyStyle $io): void
    {
        $connection->beginTransaction();
        try {
            $this->deleteBenchmarkData($connection);

            $parameterId = $this->insertReturningId($connection, 'parameter', [
                'code' => self::PARAMETER_CODE,
                'name' => 'Benchmark 30 condicoes e ' . $rules . ' regras',
                'description' => 'Massa automatica para medir busca otimizada de regras.',
                'parameter_group_id' => null,
                'deactivation_date' => null,
            ]);

            $resultFieldId = $this->insertReturningId($connection, 'result_field', [
                'parameter_id' => $parameterId,
                'code' => 'RESULTADO',
                'name' => 'Resultado',
                'field_type' => 'text',
                'source_type' => 'manual',
                'option_list_id' => null,
                'data_source_id' => null,
                'required' => true,
                'multiple_values' => false,
                'options' => '[]',
                'description' => 'Campo de resultado do benchmark.',
            ]);

            $outcomeId = $this->insertReturningId($connection, 'outcome', [
                'parameter_id' => $parameterId,
                'code' => 'MATCH',
                'name' => 'Regra encontrada',
                'description' => 'Resultado retornado quando a regra bate.',
                'result_values' => json_encode([['resultFieldId' => $resultFieldId, 'value' => 'OK']], JSON_THROW_ON_ERROR),
            ]);

            $conditions = $this->createConditions($connection, $parameterId);
            $ruleIds = $connection->executeQuery(
                "SELECT nextval(pg_get_serial_sequence('decision_rule', 'id')) FROM generate_series(1, :rules)",
                ['rules' => $rules]
            )->fetchFirstColumn();

            $this->insertRulesAndClauses($connection, array_map('intval', $ruleIds), $parameterId, $outcomeId, $conditions, $io);
            $connection->executeStatement('ANALYZE decision_rule');
            $connection->executeStatement('ANALYZE decision_rule_clause');
            $connection->commit();
        } catch (\Throwable $exception) {
            $connection->rollBack();
            throw $exception;
        }
    }

    private function deleteBenchmarkData(Connection $connection): void
    {
        $parameterId = $connection->fetchOne('SELECT id FROM "parameter" WHERE code = :code', ['code' => self::PARAMETER_CODE]);
        if (!$parameterId) {
            return;
        }

        $connection->executeStatement('DELETE FROM decision_evaluation WHERE parameter_id = :parameterId', ['parameterId' => $parameterId]);
        $connection->executeStatement('DELETE FROM decision_rule_clause WHERE rule_id IN (SELECT id FROM decision_rule WHERE parameter_id = :parameterId)', ['parameterId' => $parameterId]);
        $connection->executeStatement('DELETE FROM decision_rule WHERE parameter_id = :parameterId', ['parameterId' => $parameterId]);
        $connection->executeStatement('DELETE FROM outcome WHERE parameter_id = :parameterId', ['parameterId' => $parameterId]);
        $connection->executeStatement('DELETE FROM result_field WHERE parameter_id = :parameterId', ['parameterId' => $parameterId]);
        $connection->executeStatement('DELETE FROM condition WHERE parameter_id = :parameterId', ['parameterId' => $parameterId]);
        $connection->executeStatement('DELETE FROM "parameter" WHERE id = :parameterId', ['parameterId' => $parameterId]);
    }

    /**
     * @return array<int, array{id:int, code:string, type:string, weight:int, target:mixed}>
     */
    private function createConditions(Connection $connection, int $parameterId): array
    {
        $conditions = [];
        $types = ['number', 'text', 'date', 'boolean'];

        for ($i = 1; $i <= 30; $i++) {
            $type = $types[($i - 1) % count($types)];
            $code = sprintf('COND_%02d_%s', $i, strtoupper($type));
            $conditions[] = [
                'id' => $this->insertReturningId($connection, 'condition', [
                    'parameter_id' => $parameterId,
                    'code' => $code,
                    'name' => sprintf('Condicao %02d %s', $i, $type),
                    'field_type' => $type,
                    'source_type' => 'manual',
                    'option_list_id' => null,
                    'data_source_id' => null,
                    'referenced_parameter_id' => null,
                    'required' => false,
                    'multiple_values' => false,
                    'weight' => $i,
                    'options' => '[]',
                    'description' => 'Condicao de benchmark.',
                ]),
                'code' => $code,
                'type' => $type,
                'weight' => $i,
                'target' => $this->targetValueForType($type),
            ];
        }

        return $conditions;
    }

    /**
     * @param array<int, int> $ruleIds
     * @param array<int, array{id:int, code:string, type:string, weight:int, target:mixed}> $conditions
     */
    private function insertRulesAndClauses(Connection $connection, array $ruleIds, int $parameterId, int $outcomeId, array $conditions, SymfonyStyle $io): void
    {
        $ruleRows = [];
        $clauseRows = [];
        $validFrom = (new \DateTimeImmutable('-1 day'))->format('Y-m-d H:i:s');
        $allConditionsPriority = array_sum(array_column($conditions, 'weight'));
        $flushRows = function () use ($connection, &$ruleRows, &$clauseRows): void {
            if ([] !== $ruleRows) {
                $this->bulkInsert($connection, 'decision_rule', [
                    'id',
                    'parameter_id',
                    'name',
                    'description',
                    'priority',
                    'calculated_priority',
                    'considered_priority',
                    'specific_condition_count',
                    'active',
                    'valid_from',
                    'valid_until',
                    'outcome_id',
                ], $ruleRows, 1000);
                $ruleRows = [];
            }

            if ([] !== $clauseRows) {
                $this->bulkInsert($connection, 'decision_rule_clause', [
                    'rule_id',
                    'condition_id',
                    'operator',
                    'comparison_value',
                    'value_text',
                    'value_number',
                    'value_boolean',
                    'value_date',
                    'value_rule_id',
                    'sort_order',
                ], $clauseRows, 3000);
                $clauseRows = [];
            }
        };

        foreach ($ruleIds as $index => $ruleId) {
            if (0 === $index) {
                $ruleRows[] = [
                    'id' => $ruleId,
                    'parameter_id' => $parameterId,
                    'name' => 'Regra benchmark mais prioritaria',
                    'description' => 'Regra que deve vencer o benchmark.',
                    'priority' => null,
                    'calculated_priority' => $allConditionsPriority,
                    'considered_priority' => $allConditionsPriority,
                    'specific_condition_count' => count($conditions),
                    'active' => true,
                    'valid_from' => $validFrom,
                    'valid_until' => null,
                    'outcome_id' => $outcomeId,
                ];

                foreach ($conditions as $sortOrder => $condition) {
                    $clauseRows[] = $this->buildClauseRow($ruleId, $condition, 'equals', $condition['target'], $sortOrder);
                }

                continue;
            }

            $selectedConditions = [
                $conditions[$index % 30],
                $conditions[($index * 7) % 30],
                $conditions[($index * 13) % 30],
            ];
            $unique = [];
            foreach ($selectedConditions as $condition) {
                $unique[$condition['id']] = $condition;
            }
            $selectedConditions = array_values($unique);
            while (count($selectedConditions) < 3) {
                $selectedConditions[] = $conditions[($index + count($selectedConditions) * 11) % 30];
                $selectedConditions = array_values(array_column($selectedConditions, null, 'id'));
            }

            $calculatedPriority = array_sum(array_column($selectedConditions, 'weight'));
            $ruleRows[] = [
                'id' => $ruleId,
                'parameter_id' => $parameterId,
                'name' => sprintf('Regra benchmark %05d', $index + 1),
                'description' => 'Regra aleatoria de benchmark.',
                'priority' => null,
                'calculated_priority' => $calculatedPriority,
                'considered_priority' => $calculatedPriority,
                'specific_condition_count' => count($selectedConditions),
                'active' => true,
                'valid_from' => $validFrom,
                'valid_until' => null,
                'outcome_id' => $outcomeId,
            ];

            foreach ($selectedConditions as $sortOrder => $condition) {
                [$operator, $value] = $this->randomClauseFor($condition, $index + $sortOrder);
                $clauseRows[] = $this->buildClauseRow($ruleId, $condition, $operator, $value, $sortOrder);
            }

            if (0 === (($index + 1) % 5000)) {
                $flushRows();
                $io->text(sprintf('Preparadas %s regras...', number_format($index + 1, 0, ',', '.')));
            }
        }

        $flushRows();
    }

    /**
     * @param array{id:int, code:string, type:string, weight:int, target:mixed} $condition
     * @return array<string, mixed>
     */
    private function buildClauseRow(int $ruleId, array $condition, string $operator, mixed $value, int $sortOrder): array
    {
        $row = [
            'rule_id' => $ruleId,
            'condition_id' => $condition['id'],
            'operator' => $operator,
            'comparison_value' => in_array($operator, ['is_true', 'is_false'], true) ? null : json_encode($value, JSON_THROW_ON_ERROR),
            'value_text' => null,
            'value_number' => null,
            'value_boolean' => null,
            'value_date' => null,
            'value_rule_id' => null,
            'sort_order' => $sortOrder,
        ];

        if (!in_array($operator, ['is_true', 'is_false'], true)) {
            $row['value_text'] = trim((string) $value);
            if ('number' === $condition['type']) {
                $row['value_number'] = (float) $value;
            } elseif ('boolean' === $condition['type']) {
                $row['value_boolean'] = (bool) $value;
            } elseif ('date' === $condition['type']) {
                $row['value_date'] = (string) $value;
            }
        }

        return $row;
    }

    /**
     * @param array{id:int, code:string, type:string, weight:int, target:mixed} $condition
     * @return array{0:string, 1:mixed}
     */
    private function randomClauseFor(array $condition, int $seed): array
    {
        return match ($condition['type']) {
            'number' => match ($seed % 5) {
                0 => ['equals', 50],
                1 => ['greater_or_equal', 10 + ($seed % 40)],
                2 => ['less_or_equal', 50 + ($seed % 40)],
                3 => ['greater_than', 70 + ($seed % 20)],
                default => ['less_than', 30 + ($seed % 20)],
            },
            'date' => match ($seed % 5) {
                0 => ['equals', '2026-01-15'],
                1 => ['greater_or_equal', '2026-01-01'],
                2 => ['less_or_equal', '2026-02-01'],
                3 => ['greater_than', '2026-02-15'],
                default => ['less_than', '2025-12-01'],
            },
            'boolean' => 0 === $seed % 2 ? ['is_true', null] : ['is_false', null],
            default => match ($seed % 4) {
                0 => ['equals', 'A'],
                1 => ['equals', 'B'],
                2 => ['contains', 'A'],
                default => ['not_equals', 'A'],
            },
        };
    }

    private function targetValueForConditionCode(string $code): mixed
    {
        if (str_contains($code, '_NUMBER')) {
            return 50.0;
        }

        if (str_contains($code, '_DATE')) {
            return '2026-01-15';
        }

        if (str_contains($code, '_BOOLEAN')) {
            return true;
        }

        return 'A';
    }

    private function targetValueForType(string $type): mixed
    {
        return match ($type) {
            'number' => 50.0,
            'date' => '2026-01-15',
            'boolean' => true,
            default => 'A',
        };
    }

    /**
     * @param array<string, mixed> $data
     */
    private function insertReturningId(Connection $connection, string $table, array $data): int
    {
        $columns = array_keys($data);
        $columnSql = implode(', ', array_map(static fn (string $column): string => '"' . $column . '"', $columns));
        $valueSql = implode(', ', array_map(static fn (string $column): string => ':' . $column, $columns));

        return (int) $connection->executeQuery(
            sprintf('INSERT INTO "%s" (%s) VALUES (%s) RETURNING id', $table, $columnSql, $valueSql),
            array_map($this->normalizeSqlParam(...), $data)
        )->fetchOne();
    }

    /**
     * @param array<int, string> $columns
     * @param array<int, array<string, mixed>> $rows
     */
    private function bulkInsert(Connection $connection, string $table, array $columns, array $rows, int $chunkSize): void
    {
        foreach (array_chunk($rows, $chunkSize) as $chunkIndex => $chunk) {
            $params = [];
            $valueRows = [];

            foreach ($chunk as $rowIndex => $row) {
                $placeholders = [];
                foreach ($columns as $column) {
                    $paramName = sprintf('c%d_r%d_%s', $chunkIndex, $rowIndex, $column);
                    $placeholders[] = ':' . $paramName;
                    $params[$paramName] = $this->normalizeSqlParam($row[$column] ?? null);
                }
                $valueRows[] = '(' . implode(', ', $placeholders) . ')';
            }

            $connection->executeStatement(sprintf(
                'INSERT INTO "%s" (%s) VALUES %s',
                $table,
                implode(', ', array_map(static fn (string $column): string => '"' . $column . '"', $columns)),
                implode(', ', $valueRows)
            ), $params);
        }
    }

    private function normalizeSqlParam(mixed $value): mixed
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return $value;
    }
}
