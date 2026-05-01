<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Entity\ApiRepository;
use App\Entity\Condition;
use App\Entity\DataSource;
use App\Entity\DatabaseRepository;
use App\Entity\DecisionEvaluation;
use App\Entity\DecisionRule;
use App\Entity\Outcome;
use App\Entity\OptionList;
use App\Entity\OptionListItem;
use App\Entity\Parameter;
use App\Entity\ParameterGroup;
use App\Entity\ParameterStructureVersion;
use App\Entity\ResultField;
use App\Entity\Subscriber;
use App\Entity\SubscriberConnection;
use App\Entity\SynchronizationPending;
use App\Entity\SynchronizationPolicy;
use App\Entity\SystemSetting;
use App\Entity\SystemTenant;
use App\Entity\ValueValidationRule;
use App\Enum\ConditionFieldType;
use App\Enum\FieldSourceType;
use App\Repository\DecisionEvaluationRepository;
use App\Service\ApiTenantProvider;
use App\Service\ConfigurableTenantProvider;
use App\Service\FiscalDatabaseTenantProvider;
use App\Service\LocalTenantProvider;
use App\Service\SystemSettingReader;
use App\Service\TenantSourceModeResolver;
use App\Validation\ParameterMessages;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Tools\DsnParser;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class DecisionEngineApiTest extends FunctionalApiTestCase
{
    public function testCreateParameterPersistsGroupAndDeactivationDate(): void
    {
        $parameterGroup = $this->createParameterGroup('Tributos estaduais');

        $this->client->request('POST', '/api/parameters', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'code' => 'ICMS_MG',
                'name' => 'ICMS Minas Gerais',
                'parameterGroup' => $this->getIriFromResource($parameterGroup),
                'deactivationDate' => '2027-01-31',
                'description' => 'Parametro com agendamento de desativacao.',
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains([
            'code' => 'ICMS_MG',
            'name' => 'ICMS Minas Gerais',
            'groupName' => 'Tributos estaduais',
            'deactivationDate' => '2027-01-31',
            'description' => 'Parametro com agendamento de desativacao.',
        ]);
        self::assertSame(
            $this->getIriFromResource($parameterGroup),
            $this->client->getResponse()->toArray(false)['parameterGroup']['@id'] ?? null
        );
    }

    public function testListParametersSupportsPaginationAndDeactivatedFilter(): void
    {
        for ($index = 1; $index <= 12; $index++) {
            $this->createParameter('Parametro paginado ' . $index);
        }

        $deactivated = $this->createParameter('Parametro desativado');
        $deactivated->setDeactivationDate(new \DateTimeImmutable('yesterday'));
        $this->entityManager->flush();

        $this->client->request('GET', '/api/parameters?itemsPerPage=10');
        self::assertResponseIsSuccessful();
        $payload = $this->client->getResponse()->toArray(false);
        self::assertSame(12, $payload['totalItems'] ?? null);
        self::assertCount(10, $payload['member'] ?? []);

        $this->client->request('GET', '/api/parameters?page=2&itemsPerPage=10');
        self::assertResponseIsSuccessful();
        $payload = $this->client->getResponse()->toArray(false);
        self::assertSame(12, $payload['totalItems'] ?? null);
        self::assertCount(2, $payload['member'] ?? []);

        $this->client->request('GET', '/api/parameters?includeDeactivated=true&itemsPerPage=20');
        self::assertResponseIsSuccessful();
        $payload = $this->client->getResponse()->toArray(false);
        self::assertSame(13, $payload['totalItems'] ?? null);
        self::assertCount(13, $payload['member'] ?? []);
    }

    public function testListConditionsSupportsParameterFilterAndPagination(): void
    {
        $parameterA = $this->createParameter('Parametro filtro A');
        $parameterB = $this->createParameter('Parametro filtro B');

        for ($index = 1; $index <= 12; $index++) {
            $this->createCondition($parameterA, 'Condicao A ' . $index, ConditionFieldType::Text, false);
        }

        for ($index = 1; $index <= 3; $index++) {
            $this->createCondition($parameterB, 'Condicao B ' . $index, ConditionFieldType::Text, false);
        }

        $this->client->request('GET', '/api/conditions?parameterId=' . $parameterA->getId() . '&itemsPerPage=10');
        self::assertResponseIsSuccessful();
        $payload = $this->client->getResponse()->toArray(false);
        self::assertSame(12, $payload['totalItems'] ?? null);
        self::assertCount(10, $payload['member'] ?? []);

        foreach ($payload['member'] ?? [] as $item) {
            self::assertSame($this->getIriFromResource($parameterA), $item['parameter']['@id'] ?? null);
        }

        $this->client->request('GET', '/api/conditions?parameterId=' . $parameterA->getId() . '&page=2&itemsPerPage=10');
        self::assertResponseIsSuccessful();
        $payload = $this->client->getResponse()->toArray(false);
        self::assertSame(12, $payload['totalItems'] ?? null);
        self::assertCount(2, $payload['member'] ?? []);
    }

    public function testSubscriberDatabaseRequiresUnderscoreForLocallyCreatedParameter(): void
    {
        $this->createSystemSetting(SystemSetting::PARAMETER_DATABASE_ROLE, 'subscriber');

        $this->client->request('POST', '/api/parameters', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'code' => 'ICMS_MG',
                'name' => 'ICMS Minas Gerais',
            ],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(ParameterMessages::SUBSCRIBER_LOCAL_CODE_PREFIX_REQUIRED, $this->client->getResponse()->toArray(false)['detail'] ?? null);

        $this->client->request('POST', '/api/parameters', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'code' => '_ICMS_CLIENTE',
                'name' => 'ICMS especifico do cliente',
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains([
            'code' => '_ICMS_CLIENTE',
            'name' => 'ICMS especifico do cliente',
        ]);
    }

    public function testMockSupportUserCanCreateCentralCodeOnSubscriberDatabase(): void
    {
        $this->createSystemSetting(SystemSetting::PARAMETER_DATABASE_ROLE, 'subscriber');

        $this->client->request('POST', '/api/parameters', [
            'headers' => [
                'Content-Type' => 'application/json',
                'X-Mock-User' => 'tadeu.parreiras',
            ],
            'json' => [
                'code' => 'ICMS_SUPORTE',
                'name' => 'ICMS criado pelo suporte',
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains([
            'code' => 'ICMS_SUPORTE',
            'name' => 'ICMS criado pelo suporte',
        ]);
    }

    public function testCreateParameterStructureVersionAndRuleVersionMetadata(): void
    {
        $parameter = $this->createParameter('Parametro versionado');
        $condition = $this->createCondition($parameter, 'Estado', ConditionFieldType::Text, true, 10);
        $resultField = $this->createResultField($parameter, 'Aliquota', ConditionFieldType::Number, true);
        $outcome = $this->createOutcome($parameter, $resultField, 'Aliquota 18', 18);

        $this->client->request('POST', '/api/parameter_structure_versions', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameter),
                'versionNumber' => 1,
                'reason' => 'Carga inicial',
                'description' => 'Primeira estrutura controlada do parametro.',
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        $structureVersion = $this->client->getResponse()->toArray(false);
        self::assertSame(1, $structureVersion['versionNumber'] ?? null);
        self::assertSame('Carga inicial', $structureVersion['reason'] ?? null);

        $baseRule = $this->createRule($parameter, 'Regra base', $outcome, [
            [
                'conditionId' => $condition->getId(),
                'operator' => 'equals',
                'comparisonValue' => 'MG',
            ],
        ]);

        $this->client->request('POST', '/api/decision_rules', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameter),
                'name' => 'Regra base v2',
                'description' => 'Nova versao da regra base.',
                'previousRule' => $this->getIriFromResource($baseRule),
                'changeReason' => 'Ajuste de vigencia e rastreabilidade.',
                'structureVersion' => $structureVersion['@id'],
                'active' => true,
                'validFrom' => '2026-01-01T08:00:00+00:00',
                'outcome' => $this->getIriFromResource($outcome),
                'clauses' => [
                    [
                        'conditionId' => $condition->getId(),
                        'operator' => 'equals',
                        'comparisonValue' => 'MG',
                    ],
                ],
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains([
            'name' => 'Regra base v2',
            'ruleVersion' => 2,
            'changeReason' => 'Ajuste de vigencia e rastreabilidade.',
        ]);

        $response = $this->client->getResponse()->toArray(false);
        self::assertSame($this->getIriFromResource($baseRule), $response['previousRule']['@id'] ?? null);
        self::assertSame($structureVersion['@id'], $response['structureVersion']['@id'] ?? null);
    }

    public function testCreateSubscriberSynchronizationPolicyAndPending(): void
    {
        $parameterGroup = $this->createParameterGroup('Fiscal');
        $parameter = $this->createParameter('Parametro sincronizado');
        $parameter->setParameterGroup($parameterGroup);
        $parameter->setParameterType('tributario');
        $this->entityManager->flush();

        $this->client->request('POST', '/api/subscribers', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'code' => 'CLIENTE_001',
                'name' => 'Cliente 001',
                'active' => true,
                'description' => 'Assinante de teste.',
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        $subscriber = $this->client->getResponse()->toArray(false);
        self::assertSame('CLIENTE_001', $subscriber['tenantCustomCode'] ?? null);
        self::assertSame('Cliente 001', $subscriber['tenantName'] ?? null);

        $this->client->request('GET', '/api/tenant_provider/tenants');
        self::assertResponseIsSuccessful();
        $providerTenants = $this->client->getResponse()->toArray(false)['member'] ?? [];
        self::assertNotEmpty(array_filter($providerTenants, static fn (array $tenant): bool => ($tenant['customCode'] ?? null) === 'CLIENTE_001'));

        $this->client->request('GET', '/api/system_tenants');
        self::assertResponseIsSuccessful();
        $tenants = $this->client->getResponse()->toArray(false)['member'] ?? [];
        self::assertNotEmpty(array_filter($tenants, static fn (array $tenant): bool => ($tenant['customCode'] ?? null) === 'CLIENTE_001'));

        $this->client->request('POST', '/api/subscriber_connections', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'subscriber' => $subscriber['@id'],
                'code' => 'API_PRINCIPAL',
                'name' => 'API principal',
                'connectionType' => SubscriberConnection::TYPE_API,
                'apiBaseUrl' => 'https://cliente.example.com/api',
                'schemaName' => 'param',
                'active' => true,
                'validFrom' => '2026-01-01T00:00:00+00:00',
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains([
            'code' => 'API_PRINCIPAL',
            'connectionType' => SubscriberConnection::TYPE_API,
            'apiBaseUrl' => 'https://cliente.example.com/api',
            'schemaName' => 'param',
        ]);

        $this->client->request('POST', '/api/synchronization_policies', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'targetTable' => 'decision_rule',
                'mode' => SynchronizationPolicy::MODE_ACCEPTANCE,
                'subscriber' => $subscriber['@id'],
                'parameterGroup' => $this->getIriFromResource($parameterGroup),
                'parameterType' => 'tributario',
                'parameter' => $this->getIriFromResource($parameter),
                'requiresAcceptance' => true,
                'mandatory' => false,
                'active' => true,
                'validFrom' => '2026-01-01T00:00:00+00:00',
                'description' => 'Politica especifica do assinante.',
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        $policy = $this->client->getResponse()->toArray(false);
        self::assertSame(SynchronizationPolicy::MODE_ACCEPTANCE, $policy['mode'] ?? null);
        self::assertTrue((bool) ($policy['requiresAcceptance'] ?? false));

        $this->client->request('POST', '/api/synchronization_pendings', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'subscriber' => $subscriber['@id'],
                'policy' => $policy['@id'],
                'parameter' => $this->getIriFromResource($parameter),
                'status' => SynchronizationPending::STATUS_AWAITING_ACCEPTANCE,
                'operation' => SynchronizationPending::OPERATION_UPDATE,
                'sourceObjectType' => 'parameter',
                'sourceObjectId' => $parameter->getId(),
                'payload' => [
                    'parameterCode' => $parameter->getCode(),
                    'reason' => 'Nova regra criada no centralizador.',
                ],
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains([
            'status' => SynchronizationPending::STATUS_AWAITING_ACCEPTANCE,
            'operation' => SynchronizationPending::OPERATION_UPDATE,
            'sourceObjectType' => 'parameter',
        ]);
    }

    public function testTenantProviderReadsFiscalDatabaseAndMirrorsTenantWhenCreatingSubscriber(): void
    {
        $fiscalDatabasePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tenant_fiscal_' . bin2hex(random_bytes(6)) . '.db';
        $fiscalDsn = 'sqlite:///' . str_replace('\\', '/', $fiscalDatabasePath);
        $connection = DriverManager::getConnection((new DsnParser(['sqlite' => 'pdo_sqlite']))->parse($fiscalDsn));
        $connection->executeStatement('CREATE TABLE system_tenant (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(180) NOT NULL, custom_code VARCHAR(100) NOT NULL, description TEXT DEFAULT NULL, segment_name VARCHAR(120) DEFAULT NULL, database_name VARCHAR(120) DEFAULT NULL, database_path VARCHAR(255) DEFAULT NULL, si_status VARCHAR(30) NOT NULL, start_date DATE DEFAULT NULL, end_date DATE DEFAULT NULL, system_tenant_template_id INT DEFAULT NULL)');
        $connection->insert('system_tenant', [
            'name' => 'Cliente Fiscal',
            'custom_code' => 'FISCAL_001',
            'description' => 'Tenant vindo do modulo fiscal.',
            'segment_name' => 'Fiscal',
            'database_name' => 'fiscal_cliente',
            'database_path' => '/dados/fiscal',
            'si_status' => SystemTenant::STATUS_ACTIVE,
            'start_date' => '2026-01-01',
            'end_date' => null,
            'system_tenant_template_id' => 7,
        ]);

        $this->createSystemSetting(SystemSetting::TENANT_SOURCE_MODE, 'fiscal_db');
        $this->createSystemSetting(SystemSetting::TENANT_FISCAL_DB_DSN, $fiscalDsn);

        $this->client->request('GET', '/api/tenant_provider/tenants');
        self::assertResponseIsSuccessful();
        $providerTenants = $this->client->getResponse()->toArray(false)['member'] ?? [];
        self::assertSame('FISCAL_001', $providerTenants[0]['customCode'] ?? null);
        self::assertSame('fiscal_db', $providerTenants[0]['source'] ?? null);

        $this->client->request('POST', '/api/subscribers', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'code' => 'FISCAL_001',
                'name' => 'Nome digitado deve ser substituido',
                'active' => false,
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        $subscriber = $this->client->getResponse()->toArray(false);
        self::assertSame('FISCAL_001', $subscriber['code'] ?? null);
        self::assertSame('Cliente Fiscal', $subscriber['name'] ?? null);
        self::assertSame('Cliente Fiscal', $subscriber['tenantName'] ?? null);
        self::assertTrue((bool) ($subscriber['active'] ?? false));

        $localTenant = $this->entityManager->getRepository(SystemTenant::class)->findOneBy(['customCode' => 'FISCAL_001']);
        self::assertInstanceOf(SystemTenant::class, $localTenant);
        self::assertSame('Fiscal', $localTenant->getSegmentName());
        self::assertSame('fiscal_cliente', $localTenant->getDatabaseName());
        self::assertSame(7, $localTenant->getSystemTenantTemplateId());

        $connection->close();
        @unlink($fiscalDatabasePath);
    }

    public function testTenantProviderReadsTenantsFromExternalApi(): void
    {
        $this->createSystemSetting(SystemSetting::TENANT_SOURCE_MODE, 'api');
        $this->createSystemSetting(SystemSetting::TENANT_API_LIST_URL, 'https://central.example.com/api/tenant_provider/tenants');
        $this->createSystemSetting(SystemSetting::TENANT_API_FIND_URL, 'https://central.example.com/api/tenants/{customCode}');
        $this->createSystemSetting(SystemSetting::TENANT_API_HEADERS, '{"Authorization":"Bearer token-teste"}');

        $requestedUrls = [];
        $httpClient = new MockHttpClient(function (string $method, string $url) use (&$requestedUrls): MockResponse {
            $requestedUrls[] = $url;

            if (str_contains($url, '/tenant_provider/tenants')) {
                return new MockResponse(json_encode([
                    'member' => [
                        [
                            'id' => 80,
                            'customCode' => 'API_001',
                            'name' => 'Cliente API',
                            'description' => 'Tenant vindo de API.',
                            'segmentName' => 'Fiscal',
                            'databaseName' => 'api_cliente',
                            'siStatus' => SystemTenant::STATUS_ACTIVE,
                            'systemTenantTemplateId' => 9,
                        ],
                    ],
                ], JSON_THROW_ON_ERROR));
            }

            return new MockResponse(json_encode([
                'tenant' => [
                    'id' => 80,
                    'custom_code' => 'API_001',
                    'name' => 'Cliente API',
                    'description' => 'Tenant encontrado por codigo.',
                    'segment_name' => 'Fiscal',
                    'database_name' => 'api_cliente',
                    'si_status' => SystemTenant::STATUS_ACTIVE,
                    'system_tenant_template_id' => 9,
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $settingReader = new SystemSettingReader($this->entityManager);
        $provider = new ConfigurableTenantProvider(
            new TenantSourceModeResolver($settingReader),
            new LocalTenantProvider($this->entityManager),
            new FiscalDatabaseTenantProvider($settingReader),
            new ApiTenantProvider($settingReader, $httpClient),
        );

        $tenants = $provider->listTenants();
        self::assertCount(1, $tenants);
        self::assertSame('API_001', $tenants[0]->customCode);
        self::assertSame('api', $tenants[0]->source);

        $tenant = $provider->findByCustomCode('API_001');
        self::assertNotNull($tenant);
        self::assertSame('Cliente API', $tenant->name);
        self::assertSame('Tenant encontrado por codigo.', $tenant->description);
        self::assertSame(9, $tenant->systemTenantTemplateId);
        self::assertSame([
            'https://central.example.com/api/tenant_provider/tenants',
            'https://central.example.com/api/tenants/API_001',
        ], $requestedUrls);
    }

    public function testSynchronizationPolicyAutomaticallyCreatesParameterPending(): void
    {
        $subscriber = $this->createSubscriber('Cliente automatico');

        $policy = (new SynchronizationPolicy())
            ->setTargetTable('parameter')
            ->setMode(SynchronizationPolicy::MODE_ACCEPTANCE)
            ->setSubscriber($subscriber)
            ->setRequiresAcceptance(true)
            ->setMandatory(false)
            ->setActive(true)
            ->setValidFrom(new \DateTimeImmutable('-1 day'))
            ->setDescription('Parametro exige aceite do assinante.');

        $this->entityManager->persist($policy);
        $this->entityManager->flush();

        $this->client->request('POST', '/api/parameters', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'code' => 'AUTO_SYNC',
                'name' => 'Parametro com pendencia automatica',
                'parameterType' => 'tributario',
                'description' => 'Parametro criado no centralizador.',
            ],
        ]);

        self::assertResponseStatusCodeSame(201);

        $pending = $this->entityManager->getRepository(SynchronizationPending::class)->findOneBy([
            'subscriber' => $subscriber,
            'sourceObjectType' => 'parameter',
            'status' => SynchronizationPending::STATUS_AWAITING_ACCEPTANCE,
        ]);

        self::assertInstanceOf(SynchronizationPending::class, $pending);
        self::assertSame('parameter', $pending->getPayload()['targetTable'] ?? null);
        self::assertSame('AUTO_SYNC', $pending->getPayload()['parameterCode'] ?? null);
    }

    public function testSynchronizationPolicyAutomaticallyCreatesDecisionRulePendingByGroupAndType(): void
    {
        $subscriber = $this->createSubscriber('Cliente regras');
        $group = $this->createParameterGroup('Tributario');
        $parameter = $this->createParameter('Parametro regra sincronizada');
        $parameter->setParameterGroup($group);
        $parameter->setParameterType('fiscal');
        $this->entityManager->flush();

        $condition = $this->createCondition($parameter, 'Estado', ConditionFieldType::Text, true, 5);
        $resultField = $this->createResultField($parameter, 'Aliquota', ConditionFieldType::Number, true);
        $outcome = $this->createOutcome($parameter, $resultField, 'Aliquota 12', 12);

        $policy = (new SynchronizationPolicy())
            ->setTargetTable('decision_rule')
            ->setMode(SynchronizationPolicy::MODE_MANDATORY)
            ->setSubscriber($subscriber)
            ->setParameterGroup($group)
            ->setParameterType('fiscal')
            ->setMandatory(true)
            ->setActive(true)
            ->setValidFrom(new \DateTimeImmutable('-1 day'))
            ->setDescription('Regras fiscais devem ser sincronizadas.');

        $this->entityManager->persist($policy);
        $this->entityManager->flush();

        $this->client->request('POST', '/api/decision_rules', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameter),
                'name' => 'Regra MG obrigatoria',
                'description' => 'Regra para gerar pendencia obrigatoria.',
                'active' => true,
                'validFrom' => '2026-01-01T08:00:00+00:00',
                'outcome' => $this->getIriFromResource($outcome),
                'clauses' => [
                    [
                        'conditionId' => $condition->getId(),
                        'operator' => 'equals',
                        'comparisonValue' => 'MG',
                    ],
                ],
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        $rule = $this->client->getResponse()->toArray(false);

        $pending = $this->entityManager->getRepository(SynchronizationPending::class)->findOneBy([
            'subscriber' => $subscriber,
            'sourceObjectType' => 'decision_rule',
            'sourceObjectId' => $rule['id'] ?? null,
            'status' => SynchronizationPending::STATUS_PENDING,
        ]);

        self::assertInstanceOf(SynchronizationPending::class, $pending);
        self::assertSame('decision_rule', $pending->getPayload()['targetTable'] ?? null);
        self::assertSame('Regra MG obrigatoria', $pending->getPayload()['name'] ?? null);
    }

    public function testDisablingRuleLookupCacheExpiresCurrentParameterCacheEntries(): void
    {
        $parameter = $this->createParameter('Parametro cache desligavel');

        $this->entityManager->getConnection()->insert('rule_lookup_cache', [
            'parameter_id' => $parameter->getId(),
            'filter_hash' => hash('sha256', 'filtro'),
            'filter_text' => '{"estado":"MG"}',
            'rule_id' => null,
            'created_at' => (new \DateTimeImmutable('-1 minute'))->format('Y-m-d H:i:s'),
            'expires_at' => null,
            'expiration_reason' => null,
            'expired' => 'false',
        ]);

        $this->client->request('PATCH', $this->getIriFromResource($parameter), [
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
            'json' => [
                'ruleLookupCacheEnabled' => false,
            ],
        ]);

        self::assertResponseIsSuccessful();
        self::assertJsonContains(['ruleLookupCacheEnabled' => false]);

        $cache = $this->entityManager->getConnection()->fetchAssociative(
            'SELECT expired, expiration_reason FROM rule_lookup_cache WHERE parameter_id = :parameterId',
            ['parameterId' => $parameter->getId()]
        );

        self::assertIsArray($cache);
        self::assertTrue((bool) $cache['expired']);
        self::assertSame('cache desabilitado no parametro', $cache['expiration_reason']);
    }

    public function testDisablingGlobalRuleLookupCacheExpiresAllCacheEntriesAndStopsNewWrites(): void
    {
        $parameter = $this->createParameter('Parametro cache global');
        $anotherParameter = $this->createParameter('Outro parametro cache global');

        foreach ([$parameter, $anotherParameter] as $index => $currentParameter) {
            $this->entityManager->getConnection()->insert('rule_lookup_cache', [
                'parameter_id' => $currentParameter->getId(),
                'filter_hash' => hash('sha256', 'filtro-global-' . $index),
                'filter_text' => '{"estado":"MG"}',
                'rule_id' => null,
                'created_at' => (new \DateTimeImmutable('-1 minute'))->format('Y-m-d H:i:s'),
                'expires_at' => null,
                'expiration_reason' => null,
                'expired' => 'false',
            ]);
        }

        $this->client->request('POST', '/api/system_settings', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'code' => SystemSetting::RULE_LOOKUP_CACHE_ENABLED,
                'name' => 'Cache global de busca de regras',
                'value' => 'true',
                'description' => 'Configuracao global do cache de busca.',
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        $setting = $this->client->getResponse()->toArray(false);

        $this->client->request('PATCH', $setting['@id'], [
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
            'json' => [
                'value' => 'false',
            ],
        ]);

        self::assertResponseIsSuccessful();
        self::assertJsonContains(['value' => 'false']);

        $summary = $this->entityManager->getConnection()->fetchAssociative(
            'SELECT COUNT(*) AS total, SUM(CASE WHEN expired THEN 1 ELSE 0 END) AS expired_count, MIN(expiration_reason) AS reason FROM rule_lookup_cache'
        );

        self::assertIsArray($summary);
        self::assertSame(2, (int) $summary['total']);
        self::assertSame(2, (int) $summary['expired_count']);
        self::assertSame('cache global desabilitado', $summary['reason']);

        $parameter = $this->entityManager->getRepository(Parameter::class)->find($parameter->getId());
        self::assertInstanceOf(Parameter::class, $parameter);

        $condition = $this->createCondition($parameter, 'Estado cache global', ConditionFieldType::Text, true, 10);
        $resultField = $this->createResultField($parameter, 'Aliquota cache global', ConditionFieldType::Number, true);
        $outcome = $this->createOutcome($parameter, $resultField, 'Resultado cache global', 18);
        $this->createRule($parameter, 'Regra cache global', $outcome, [
            [
                'conditionId' => $condition->getId(),
                'operator' => 'equals',
                'comparisonValue' => 'MG',
            ],
        ]);

        $this->client->request('POST', '/api/decision_evaluations/resolve', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameterId' => $parameter->getId(),
                'values' => [
                    [
                        'conditionId' => $condition->getId(),
                        'value' => 'MG',
                    ],
                ],
            ],
        ]);

        self::assertResponseIsSuccessful();
        self::assertJsonContains(['matched' => true]);

        $activeCacheCount = $this->entityManager->getConnection()->fetchOne(
            'SELECT COUNT(*) FROM rule_lookup_cache WHERE expired = false'
        );

        self::assertSame(0, (int) $activeCacheCount);
    }

    public function testRuleLookupAuditLogCanBeQueriedByParameterAndRule(): void
    {
        $parameter = $this->createParameter('Parametro auditoria API');
        $condition = $this->createCondition($parameter, 'Estado', ConditionFieldType::Text, true, 10);
        $resultField = $this->createResultField($parameter, 'Aliquota', ConditionFieldType::Number, true);
        $outcome = $this->createOutcome($parameter, $resultField, 'Aliquota 18', 18);
        $rule = $this->createRule($parameter, 'Regra MG auditavel', $outcome, [
            [
                'conditionId' => $condition->getId(),
                'operator' => 'equals',
                'comparisonValue' => 'MG',
            ],
        ]);

        $this->client->request('POST', '/api/decision_evaluations/resolve', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameterId' => $parameter->getId(),
                'values' => [
                    [
                        'conditionId' => $condition->getId(),
                        'value' => 'MG',
                    ],
                ],
            ],
        ]);

        self::assertResponseIsSuccessful();

        $this->client->request('GET', sprintf('/api/rule_lookup_audit_logs?parameterId=%d&ruleId=%d&limit=1', $parameter->getId(), $rule->getId()));

        self::assertResponseIsSuccessful();
        $response = $this->client->getResponse()->toArray(false);
        $items = $response['member'] ?? $response['hydra:member'] ?? [];
        self::assertCount(1, $items);
        self::assertSame($parameter->getId(), $items[0]['parameterId'] ?? null);
        self::assertSame($rule->getId(), $items[0]['ruleId'] ?? null);
        self::assertArrayHasKey('details', $items[0]);
    }

    public function testSubscriberCanPullAcceptAndApplyLocalParameterPending(): void
    {
        $subscriber = $this->createSubscriber('Cliente pull');
        $parameter = $this->createParameter('Parametro para assinante');

        $pending = (new SynchronizationPending())
            ->setSubscriber($subscriber)
            ->setParameter($parameter)
            ->setStatus(SynchronizationPending::STATUS_AWAITING_ACCEPTANCE)
            ->setOperation(SynchronizationPending::OPERATION_CREATE)
            ->setSourceObjectType('parameter')
            ->setSourceObjectId($parameter->getId())
            ->setPayload([
                'code' => 'PARAM_ASSINANTE',
                'name' => 'Parametro recebido pelo assinante',
                'parameterType' => 'fiscal',
                'ruleLookupCacheEnabled' => true,
                'description' => 'Criado pela sincronizacao.',
            ]);

        $this->entityManager->persist($pending);
        $this->entityManager->flush();

        $this->client->request('GET', '/api/subscriber_sync/pending?subscriberCode=' . urlencode($subscriber->getCode()));

        self::assertResponseIsSuccessful();
        $pullResponse = $this->client->getResponse()->toArray(false);
        self::assertCount(1, $pullResponse['items'] ?? []);
        self::assertSame('PARAM_ASSINANTE', $pullResponse['items'][0]['payload']['code'] ?? null);

        $this->client->request('POST', sprintf('/api/subscriber_sync/pending/%d/accept', $pending->getId()), [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => ['subscriberCode' => $subscriber->getCode()],
        ]);

        self::assertResponseIsSuccessful();
        self::assertJsonContains(['status' => SynchronizationPending::STATUS_ACCEPTED]);

        $this->client->request('POST', '/api/subscriber_sync/apply-local', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => $pullResponse['items'][0],
        ]);

        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            'applied' => true,
            'objectType' => 'parameter',
            'code' => 'PARAM_ASSINANTE',
        ]);
    }

    public function testCreateParameterGroupExposesCollectionResource(): void
    {
        $this->client->request('POST', '/api/parameter_groups', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'code' => 'FISCAL',
                'name' => 'Fiscal',
                'description' => 'Grupo geral de parametros fiscais.',
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains([
            'code' => 'FISCAL',
            'name' => 'Fiscal',
            'description' => 'Grupo geral de parametros fiscais.',
        ]);

        $this->client->request('GET', '/api/parameter_groups');

        self::assertResponseIsSuccessful();
        $response = $this->client->getResponse()->toArray(false);
        $items = $response['member'] ?? $response['hydra:member'] ?? [];
        self::assertCount(1, $items);
        self::assertSame('Fiscal', $items[0]['name'] ?? null);
    }

    public function testDeleteParameterGroupReturns422WhenGroupIsInUse(): void
    {
        $parameterGroup = $this->createParameterGroup('Grupo em uso');
        $parameter = $this->createParameter('Parametro vinculado');
        $parameter->setParameterGroup($parameterGroup);
        $this->entityManager->flush();

        $this->client->request('DELETE', $this->getIriFromResource($parameterGroup));

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains([
            'description' => 'Nao e possivel excluir um grupo de parametros associado a parametros.',
        ]);
    }

    public function testDeleteUnusedParameterGroupReturns204(): void
    {
        $parameterGroup = $this->createParameterGroup('Grupo livre');

        $this->client->request('DELETE', $this->getIriFromResource($parameterGroup));

        self::assertResponseStatusCodeSame(204);
    }

    public function testCreateOutcomeReturns422WhenCodeAlreadyExistsWithinParameter(): void
    {
        $parameter = $this->createParameter('Tributacao');
        $resultField = $this->createResultField($parameter, 'Percentual de imposto', ConditionFieldType::Number, true);

        $this->client->request('POST', '/api/outcomes', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameter),
                'code' => 'PADRAO',
                'name' => 'Combinacao padrao',
                'description' => 'Primeira combinacao.',
                'resultValues' => [
                    [
                        'resultFieldId' => $resultField->getId(),
                        'value' => '17',
                    ],
                ],
            ],
        ]);

        self::assertResponseStatusCodeSame(201);

        $this->client->request('POST', '/api/outcomes', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameter),
                'code' => 'PADRAO',
                'name' => 'Combinacao duplicada',
                'description' => 'Segunda combinacao.',
                'resultValues' => [
                    [
                        'resultFieldId' => $resultField->getId(),
                        'value' => '18',
                    ],
                ],
            ],
        ]);

        self::assertResponseStatusCodeSame(422);
        $this->assertFirstViolation('code', 'Ja existe outra combinacao de resultados com o mesmo codigo dentro do parametro.');
    }

    public function testCreateConditionReturns422WhenCodeAlreadyExistsWithinParameter(): void
    {
        $parameter = $this->createParameter('Credito');

        $this->client->request('POST', '/api/conditions', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameter),
                'code' => 'IDADE',
                'name' => 'Idade base',
                'fieldType' => 'number',
                'sourceType' => 'manual',
                'required' => true,
                'options' => [],
                'description' => 'Primeira condicao.',
            ],
        ]);

        self::assertResponseStatusCodeSame(201);

        $this->client->request('POST', '/api/conditions', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameter),
                'code' => 'IDADE',
                'name' => 'Idade duplicada',
                'fieldType' => 'number',
                'sourceType' => 'manual',
                'required' => false,
                'options' => [],
                'description' => 'Segunda condicao.',
            ],
        ]);

        self::assertResponseStatusCodeSame(422);
        $this->assertFirstViolation('code', 'Ja existe outra condicao com o mesmo codigo dentro do parametro.');
    }

    public function testCreateOptionConditionReturns422WhenSourceTypeIsNotGenericList(): void
    {
        $parameter = $this->createParameter('Parametro com lista');
        $optionList = $this->createOptionList('Estados');

        $this->client->request('POST', '/api/conditions', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameter),
                'code' => 'ESTADO',
                'name' => 'Estado',
                'fieldType' => 'option',
                'sourceType' => 'manual',
                'optionList' => $this->getIriFromResource($optionList),
                'required' => false,
                'multipleValues' => false,
                'options' => [],
                'description' => 'Condicao de lista com origem invalida.',
            ],
        ]);

        self::assertResponseStatusCodeSame(422);
        $this->assertFirstViolation('sourceType', 'Condicoes do tipo lista devem usar listas genericas.');
    }

    public function testCreateParameterConditionPersistsReferencedParameter(): void
    {
        $parameter = $this->createParameter('Parametro de destino');
        $referencedParameter = $this->createParameter('Parametro referenciado');

        $this->client->request('POST', '/api/conditions', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameter),
                'code' => 'REGRA_ORIGEM',
                'name' => 'Regra de origem',
                'fieldType' => 'parameter',
                'sourceType' => 'manual',
                'referencedParameter' => $this->getIriFromResource($referencedParameter),
                'required' => false,
                'multipleValues' => false,
                'options' => [],
                'description' => 'Condicao que referencia outro parametro.',
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        $response = $this->client->getResponse()->toArray(false);
        self::assertSame('parameter', $response['fieldType'] ?? null);
        self::assertFalse((bool) ($response['multipleValues'] ?? true));
        self::assertSame(
            $this->getIriFromResource($referencedParameter),
            $response['referencedParameter']['@id'] ?? null
        );
    }

    public function testCreateParameterConditionReturns422WhenReferencedParameterIsMissing(): void
    {
        $parameter = $this->createParameter('Parametro de destino');

        $this->client->request('POST', '/api/conditions', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameter),
                'code' => 'REGRA_ORIGEM',
                'name' => 'Regra de origem',
                'fieldType' => 'parameter',
                'sourceType' => 'manual',
                'required' => false,
                'multipleValues' => false,
                'options' => [],
                'description' => 'Condicao sem parametro referenciado.',
            ],
        ]);

        self::assertResponseStatusCodeSame(422);
        $this->assertFirstViolation('referencedParameter', 'Selecione o parametro que sera referenciado por esta condicao.');
    }

    public function testCreateResultFieldReturns422WhenFieldTypeIsParameter(): void
    {
        $parameter = $this->createParameter('Parametro de resultados');

        $this->client->request('POST', '/api/result_fields', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameter),
                'code' => 'CAMPO_INVALIDO',
                'name' => 'Campo invalido',
                'fieldType' => 'parameter',
                'sourceType' => 'manual',
                'required' => false,
                'multipleValues' => false,
                'options' => [],
                'description' => 'Campo invalido para validar a API.',
            ],
        ]);

        self::assertResponseStatusCodeSame(422);
        $this->assertFirstViolation('fieldType', 'Campo de resultado nao pode usar o tipo parametro.');
    }

    public function testGlobalOptionListCanBeReusedAcrossDifferentParameters(): void
    {
        $parameterA = $this->createParameter('Parametro A');
        $parameterB = $this->createParameter('Parametro B');

        $this->client->request('POST', '/api/option_lists', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'code' => 'PERFIL_GLOBAL',
                'name' => 'Perfil global',
                'description' => 'Lista reutilizavel para qualquer parametro.',
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        $createdList = $this->client->getResponse()->toArray(false);
        $optionListIri = (string) ($createdList['@id'] ?? '');

        $this->client->request('POST', '/api/conditions', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameterA),
                'code' => 'PERFIL_A',
                'name' => 'Perfil A',
                'fieldType' => 'option',
                'sourceType' => 'list',
                'optionList' => $optionListIri,
                'required' => false,
                'options' => [],
                'description' => 'Condicao do parametro A usando lista global.',
            ],
        ]);

        self::assertResponseStatusCodeSame(201);

        $this->client->request('POST', '/api/conditions', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameterB),
                'code' => 'PERFIL_B',
                'name' => 'Perfil B',
                'fieldType' => 'option',
                'sourceType' => 'list',
                'optionList' => $optionListIri,
                'required' => false,
                'options' => [],
                'description' => 'Condicao do parametro B usando a mesma lista global.',
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
    }

    public function testCreateDatabaseRepositoryReturns422WhenCodeAlreadyExistsGlobally(): void
    {
        $payload = [
            'code' => 'ERP_PRINCIPAL',
            'name' => 'ERP principal',
            'description' => 'Conexao global do ERP.',
            'driver' => 'pdo_pgsql',
            'host' => 'db.interno.local',
            'port' => 5432,
            'databaseName' => 'erp_core',
            'schemaName' => 'public',
            'username' => 'integracao',
            'password' => 'segredo',
        ];

        $this->client->request('POST', '/api/database_repositories', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => $payload,
        ]);

        self::assertResponseStatusCodeSame(201);

        $this->client->request('POST', '/api/database_repositories', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => array_merge($payload, [
                'name' => 'ERP secundario',
                'host' => 'replica.interno.local',
            ]),
        ]);

        self::assertResponseStatusCodeSame(422);
        $this->assertFirstViolation('code', 'Ja existe outro repositorio BD com o mesmo codigo.');
    }

    public function testGlobalDataSourceCanBeReusedAcrossDifferentParameters(): void
    {
        $parameterA = $this->createParameter('Parametro A');
        $parameterB = $this->createParameter('Parametro B');
        $repository = $this->createDatabaseRepository('ERP central');

        $this->client->request('POST', '/api/data_sources', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'code' => 'CLIENTES_ATIVOS',
                'name' => 'Clientes ativos',
                'description' => 'Fonte global para leitura de clientes.',
                'databaseRepository' => $this->getIriFromResource($repository),
                'sqlQuery' => 'select id, nome from clientes where ativo = 1',
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        $createdSource = $this->client->getResponse()->toArray(false);
        $dataSourceIri = (string) ($createdSource['@id'] ?? '');

        $this->client->request('POST', '/api/conditions', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameterA),
                'code' => 'CLIENTE_A',
                'name' => 'Cliente A',
                'fieldType' => 'text',
                'sourceType' => 'data_source',
                'dataSource' => $dataSourceIri,
                'required' => false,
                'options' => [],
                'description' => 'Condicao usando fonte global.',
            ],
        ]);

        self::assertResponseStatusCodeSame(201);

        $this->client->request('POST', '/api/conditions', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameterB),
                'code' => 'CLIENTE_B',
                'name' => 'Cliente B',
                'fieldType' => 'text',
                'sourceType' => 'data_source',
                'dataSource' => $dataSourceIri,
                'required' => false,
                'options' => [],
                'description' => 'Outra condicao usando a mesma fonte global.',
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
    }

    public function testCreateDataSourceReturns422WhenCodeAlreadyExistsGlobally(): void
    {
        $repository = $this->createDatabaseRepository('Base fiscal');

        $payload = [
            'code' => 'NCM_ATIVOS',
            'name' => 'NCM ativos',
            'description' => 'Fonte global com codigos NCM.',
            'databaseRepository' => $this->getIriFromResource($repository),
            'sqlQuery' => 'select codigo, descricao from ncm',
        ];

        $this->client->request('POST', '/api/data_sources', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => $payload,
        ]);

        self::assertResponseStatusCodeSame(201);

        $this->client->request('POST', '/api/data_sources', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => array_merge($payload, [
                'name' => 'NCM ativos duplicado',
                'sqlQuery' => 'select codigo from ncm',
            ]),
        ]);

        self::assertResponseStatusCodeSame(422);
        $this->assertFirstViolation('code', 'Ja existe outra fonte de dados com o mesmo codigo.');
    }

    public function testDeleteDatabaseRepositoryReturns422WhenRepositoryIsUsedByDataSource(): void
    {
        $repository = $this->createDatabaseRepository('ERP central');
        $this->createDataSource($repository, 'Clientes ERP');

        $this->client->request('DELETE', $this->getIriFromResource($repository));

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains([
            'description' => 'Nao e possivel excluir um repositorio BD associado a fontes de dados.',
        ]);
    }

    public function testDeleteApiRepositoryReturns422WhenRepositoryIsUsedByDataSource(): void
    {
        $repository = $this->createApiRepository('Servico fiscal');
        $this->createApiDataSource($repository, 'Categorias API');

        $this->client->request('DELETE', $this->getIriFromResource($repository));

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains([
            'description' => 'Nao e possivel excluir um repositorio API associado a fontes de dados.',
        ]);
    }

    public function testDeleteDataSourceReturns422WhenSourceIsUsedByCondition(): void
    {
        $parameter = $this->createParameter('Parametro com fonte');
        $repository = $this->createDatabaseRepository('DB operacional');
        $dataSource = $this->createDataSource($repository, 'Produtos ativos');

        $this->client->request('POST', '/api/conditions', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameter),
                'code' => 'PRODUTO',
                'name' => 'Produto',
                'fieldType' => 'text',
                'sourceType' => 'data_source',
                'dataSource' => $this->getIriFromResource($dataSource),
                'required' => false,
                'options' => [],
                'description' => 'Condicao ligada a uma fonte global.',
            ],
        ]);

        self::assertResponseStatusCodeSame(201);

        $this->client->request('DELETE', $this->getIriFromResource($dataSource));

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains([
            'description' => 'Nao e possivel excluir uma fonte de dados associada a condicoes.',
        ]);
    }

    public function testDeleteDatabaseRepositoryReturns204WhenRepositoryIsUnused(): void
    {
        $repository = $this->createDatabaseRepository('Repositorio livre');

        $this->client->request('DELETE', $this->getIriFromResource($repository));

        self::assertResponseStatusCodeSame(204);
    }

    public function testDeleteApiRepositoryReturns204WhenRepositoryIsUnused(): void
    {
        $repository = $this->createApiRepository('API livre');

        $this->client->request('DELETE', $this->getIriFromResource($repository));

        self::assertResponseStatusCodeSame(204);
    }

    public function testDeleteDataSourceReturns204WhenSourceIsUnused(): void
    {
        $repository = $this->createDatabaseRepository('DB livre');
        $dataSource = $this->createDataSource($repository, 'Fonte livre');

        $this->client->request('DELETE', $this->getIriFromResource($dataSource));

        self::assertResponseStatusCodeSame(204);
    }

    public function testDeleteOptionListReturns422WhenListIsUsedByCondition(): void
    {
        $parameter = $this->createParameter('Parametro com lista');
        $optionList = $this->createOptionList('Perfil global');

        $this->client->request('POST', '/api/conditions', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameter),
                'code' => 'PERFIL_CONDICAO',
                'name' => 'Perfil condicao',
                'fieldType' => 'option',
                'sourceType' => 'list',
                'optionList' => $this->getIriFromResource($optionList),
                'required' => false,
                'options' => [],
                'description' => 'Condicao usando lista global.',
            ],
        ]);

        self::assertResponseStatusCodeSame(201);

        $this->client->request('DELETE', $this->getIriFromResource($optionList));

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains([
            'description' => 'Nao e possivel excluir uma lista reutilizavel associada a condicoes.',
        ]);
    }

    public function testDeleteOptionListReturns204WhenListIsUnused(): void
    {
        $optionList = $this->createOptionList('Lista livre');

        $this->client->request('DELETE', $this->getIriFromResource($optionList));

        self::assertResponseStatusCodeSame(204);
    }

    public function testCreateRuleReturns422WhenClauseReferencesConditionFromAnotherParameter(): void
    {
        $parameterA = $this->createParameter('Parametro A');
        $parameterB = $this->createParameter('Parametro B');
        $condition = $this->createCondition($parameterA, 'Idade', ConditionFieldType::Number, true);
        $resultField = $this->createResultField($parameterB, 'Percentual', ConditionFieldType::Number, true);
        $outcome = $this->createOutcome($parameterB, $resultField, 'Padrao', '15');

        $this->client->request('POST', '/api/decision_rules', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameterB),
                'name' => 'Regra invalida',
                'description' => 'Referencia uma condicao de outro parametro.',
                'priority' => 100,
                'active' => true,
                'validFrom' => '2026-01-01T08:00:00+00:00',
                'outcome' => $this->getIriFromResource($outcome),
                'clauses' => [
                    [
                        'conditionId' => $condition->getId(),
                        'operator' => 'equals',
                        'comparisonValue' => '18',
                    ],
                ],
            ],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains([
            'description' => 'A clausula 1 referencia uma condicao inexistente no parametro selecionado.',
        ]);
    }

    public function testCreateRuleReturns422WhenParameterConditionClauseReferencesRuleFromAnotherParameter(): void
    {
        $referencedParameter = $this->createParameter('Parametro referenciado');
        $otherParameter = $this->createParameter('Outro parametro');
        $targetParameter = $this->createParameter('Parametro destino');

        $referencedResultField = $this->createResultField($referencedParameter, 'Faixa', ConditionFieldType::Text, true);
        $referencedOutcome = $this->createOutcome($referencedParameter, $referencedResultField, 'Faixa MG', 'MG');
        $referencedRule = $this->createRule($referencedParameter, 'Regra referenciada', $referencedOutcome, []);

        $otherResultField = $this->createResultField($otherParameter, 'Perfil', ConditionFieldType::Text, true);
        $otherOutcome = $this->createOutcome($otherParameter, $otherResultField, 'Perfil A', 'A');
        $otherRule = $this->createRule($otherParameter, 'Regra externa', $otherOutcome, []);

        $condition = $this->createCondition(
            $targetParameter,
            'Regra do parametro de origem',
            ConditionFieldType::Parameter,
            true,
            referencedParameter: $referencedParameter
        );
        $resultField = $this->createResultField($targetParameter, 'Aliquota', ConditionFieldType::Number, true);
        $outcome = $this->createOutcome($targetParameter, $resultField, 'Aliquota MG', '18');

        self::assertNotSame($referencedRule->getId(), $otherRule->getId());

        $this->client->request('POST', '/api/decision_rules', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($targetParameter),
                'name' => 'Regra com parametro invalido',
                'description' => 'Aponta para regra de outro parametro.',
                'priority' => 100,
                'active' => true,
                'validFrom' => '2026-01-01T08:00:00+00:00',
                'outcome' => $this->getIriFromResource($outcome),
                'clauses' => [
                    [
                        'conditionId' => $condition->getId(),
                        'operator' => 'equals',
                        'comparisonValue' => $otherRule->getId(),
                    ],
                ],
            ],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains([
            'description' => 'A clausula 1 precisa apontar uma regra valida do parametro referenciado na condicao "Regra do parametro de origem".',
        ]);
    }

    public function testCreateRuleCalculatesPrioritiesFromConditionWeightsWhenManualPriorityIsMissing(): void
    {
        $parameter = $this->createParameter('Parametro com peso');
        $conditionA = $this->createCondition($parameter, 'Idade', ConditionFieldType::Number, true, 15);
        $conditionB = $this->createCondition($parameter, 'Perfil', ConditionFieldType::Text, false, 35);
        $resultField = $this->createResultField($parameter, 'Aliquota', ConditionFieldType::Number, true);
        $outcome = $this->createOutcome($parameter, $resultField, 'Padrao', '12');

        $this->client->request('POST', '/api/decision_rules', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameter),
                'name' => 'Regra por peso',
                'description' => 'Usa o somatorio dos pesos das condicoes.',
                'active' => true,
                'validFrom' => '2026-01-01T08:00:00+00:00',
                'outcome' => $this->getIriFromResource($outcome),
                'clauses' => [
                    [
                        'conditionId' => $conditionA->getId(),
                        'operator' => 'greater_or_equal',
                        'comparisonValue' => '18',
                    ],
                    [
                        'conditionId' => $conditionB->getId(),
                        'operator' => 'equals',
                        'comparisonValue' => 'premium',
                    ],
                ],
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains([
            'calculatedPriority' => 50,
            'consideredPriority' => 50,
            'specificConditionCount' => 2,
        ]);
    }

    public function testCreateRuleKeepsManualPriorityAsConsideredPriority(): void
    {
        $parameter = $this->createParameter('Parametro com prioridade');
        $condition = $this->createCondition($parameter, 'Categoria', ConditionFieldType::Text, true, 25);
        $resultField = $this->createResultField($parameter, 'Aliquota', ConditionFieldType::Number, true);
        $outcome = $this->createOutcome($parameter, $resultField, 'Premium', '18');

        $this->client->request('POST', '/api/decision_rules', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameter),
                'name' => 'Regra manual',
                'description' => 'Usa prioridade manual.',
                'priority' => 140,
                'active' => true,
                'validFrom' => '2026-01-01T08:00:00+00:00',
                'outcome' => $this->getIriFromResource($outcome),
                'clauses' => [
                    [
                        'conditionId' => $condition->getId(),
                        'operator' => 'equals',
                        'comparisonValue' => 'premium',
                    ],
                ],
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains([
            'priority' => 140,
            'calculatedPriority' => 25,
            'consideredPriority' => 140,
            'specificConditionCount' => 1,
        ]);
    }

    public function testPatchRuleReturns405BecauseRulesAreImmutable(): void
    {
        $parameter = $this->createParameter('Parametro imutavel');
        $condition = $this->createCondition($parameter, 'Valor', ConditionFieldType::Number, true);
        $resultField = $this->createResultField($parameter, 'Percentual', ConditionFieldType::Number, true);
        $outcome = $this->createOutcome($parameter, $resultField, 'Padrao', '15');
        $rule = $this->createRule($parameter, 'Regra imutavel', $outcome, [
            [
                'conditionId' => $condition->getId(),
                'operator' => 'greater_or_equal',
                'comparisonValue' => '10',
            ],
        ]);

        $this->client->request('PATCH', $this->getIriFromResource($rule), [
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
            'json' => [
                'name' => 'Regra alterada',
            ],
        ]);

        self::assertResponseStatusCodeSame(405);
    }

    public function testExpireRuleReturns200WhenFutureValidityEndIsProvided(): void
    {
        $parameter = $this->createParameter('Parametro expirar');
        $condition = $this->createCondition($parameter, 'Idade', ConditionFieldType::Number, true);
        $resultField = $this->createResultField($parameter, 'Aliquota', ConditionFieldType::Number, true);
        $outcome = $this->createOutcome($parameter, $resultField, 'Padrao', '15');
        $rule = $this->createRule($parameter, 'Regra para vencer', $outcome, [
            [
                'conditionId' => $condition->getId(),
                'operator' => 'greater_or_equal',
                'comparisonValue' => '18',
            ],
        ], validFrom: new \DateTimeImmutable('-1 day'));

        $validUntil = new \DateTimeImmutable('+3 hours');

        $this->client->request('POST', $this->getIriFromResource($rule) . '/expire', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'validUntil' => $validUntil->format(DATE_ATOM),
            ],
        ]);

        self::assertResponseStatusCodeSame(200);
        self::assertJsonContains([
            'name' => 'Regra para vencer',
        ]);
        self::assertSame(
            $validUntil->format('Y-m-d\TH:i'),
            substr((string) ($this->client->getResponse()->toArray(false)['validUntil'] ?? ''), 0, 16)
        );
    }

    public function testExpireRuleReturns422WhenRuleAlreadyHasValidityEnd(): void
    {
        $parameter = $this->createParameter('Parametro encerrado');
        $condition = $this->createCondition($parameter, 'Idade', ConditionFieldType::Number, true);
        $resultField = $this->createResultField($parameter, 'Aliquota', ConditionFieldType::Number, true);
        $outcome = $this->createOutcome($parameter, $resultField, 'Padrao', '15');
        $rule = $this->createRule(
            $parameter,
            'Regra encerrada',
            $outcome,
            [
                [
                    'conditionId' => $condition->getId(),
                    'operator' => 'greater_or_equal',
                    'comparisonValue' => '18',
                ],
            ],
            validFrom: new \DateTimeImmutable('-2 days'),
            validUntil: new \DateTimeImmutable('+1 day')
        );

        $this->client->request('POST', $this->getIriFromResource($rule) . '/expire', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'validUntil' => (new \DateTimeImmutable('+3 days'))->format(DATE_ATOM),
            ],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains([
            'description' => 'Esta regra ja possui vigencia final definida.',
        ]);
    }

    public function testDeleteRuleReturns422WhenRuleIsUsedByEvaluationHistory(): void
    {
        $parameter = $this->createParameter('Parametro historico');
        $condition = $this->createCondition($parameter, 'Idade', ConditionFieldType::Number, true);
        $resultField = $this->createResultField($parameter, 'Aliquota', ConditionFieldType::Number, true);
        $outcome = $this->createOutcome($parameter, $resultField, 'Padrao', '12');
        $rule = $this->createRule($parameter, 'Regra historica', $outcome, [
            [
                'conditionId' => $condition->getId(),
                'operator' => 'greater_or_equal',
                'comparisonValue' => '18',
            ],
        ]);

        $this->createEvaluation($parameter, $outcome, $rule);

        $this->client->request('DELETE', $this->getIriFromResource($rule));

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains([
            'description' => 'Nao e possivel excluir uma regra associada ao historico de avaliacoes.',
        ]);
    }

    public function testResolveEvaluationIgnoresRuleOutsideValidityWindow(): void
    {
        $parameter = $this->createParameter('Parametro com vigencia');
        $condition = $this->createCondition($parameter, 'Idade', ConditionFieldType::Number, true);
        $resultField = $this->createResultField($parameter, 'Aliquota', ConditionFieldType::Number, true);
        $outcome = $this->createOutcome($parameter, $resultField, 'Expirada', '9');
        $this->createRule(
            $parameter,
            'Regra expirada',
            $outcome,
            [
                [
                    'conditionId' => $condition->getId(),
                    'operator' => 'greater_or_equal',
                    'comparisonValue' => '18',
                ],
            ],
            priority: 100,
            validFrom: new \DateTimeImmutable('-5 days'),
            validUntil: new \DateTimeImmutable('-1 day')
        );

        $this->client->request('POST', '/api/decision_evaluations/resolve', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameterId' => $parameter->getId(),
                'values' => [
                    [
                        'conditionId' => $condition->getId(),
                        'value' => 24,
                    ],
                ],
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains([
            'matched' => false,
            'message' => 'Nenhuma regra ativa correspondeu aos valores informados.',
        ]);
    }

    public function testCreateRuleWithoutConditionsReturns201WhenParameterHasNoConditions(): void
    {
        $parameter = $this->createParameter('Parametro sem condicoes');
        $resultField = $this->createResultField($parameter, 'Aliquota direta', ConditionFieldType::Number, true);
        $outcome = $this->createOutcome($parameter, $resultField, 'Combinacao direta', '7');

        $this->client->request('POST', '/api/decision_rules', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameter),
                'name' => 'Regra padrao direta',
                'active' => true,
                'validFrom' => '2026-01-01T08:00:00+00:00',
                'outcome' => $this->getIriFromResource($outcome),
                'clauses' => [],
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains([
            'name' => 'Regra padrao direta',
            'clauses' => [],
        ]);
    }

    public function testResolveEvaluationMatchesRuleWithoutConditionsWhenParameterHasDirectValuesOnly(): void
    {
        $parameter = $this->createParameter('Parametro direto');
        $resultField = $this->createResultField($parameter, 'Aliquota direta', ConditionFieldType::Number, true);
        $outcome = $this->createOutcome($parameter, $resultField, 'Saida direta', '11');

        $this->client->request('POST', '/api/decision_rules', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameter),
                'name' => 'Regra sem condicoes',
                'active' => true,
                'validFrom' => '2026-01-01T08:00:00+00:00',
                'outcome' => $this->getIriFromResource($outcome),
                'clauses' => [],
            ],
        ]);
        self::assertResponseStatusCodeSame(201);

        $this->client->request('POST', '/api/decision_evaluations/resolve', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameterId' => $parameter->getId(),
                'values' => [],
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains([
            'matched' => true,
            'matchedRuleName' => 'Regra sem condicoes',
            'matchedOutcomeName' => 'Saida direta',
        ]);
    }

    public function testCreateRuleWithoutConditionsReturns422WhenParameterStillHasConditions(): void
    {
        $parameter = $this->createParameter('Parametro com condicao');
        $this->createCondition($parameter, 'Estado', ConditionFieldType::Text, false);
        $resultField = $this->createResultField($parameter, 'Aliquota', ConditionFieldType::Number, true);
        $outcome = $this->createOutcome($parameter, $resultField, 'Combinacao', '12');

        $this->client->request('POST', '/api/decision_rules', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameter),
                'name' => 'Regra vazia invalida',
                'active' => true,
                'validFrom' => '2026-01-01T08:00:00+00:00',
                'outcome' => $this->getIriFromResource($outcome),
                'clauses' => [],
            ],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains([
            'description' => 'Cadastre ao menos uma condicao dentro da regra.',
        ]);
    }

    public function testResolveEvaluationPrefersRuleWithHigherCalculatedPriority(): void
    {
        $parameter = $this->createParameter('Parametro com ordenacao');
        $baseCondition = $this->createCondition($parameter, 'Idade', ConditionFieldType::Number, true, 10);
        $detailCondition = $this->createCondition($parameter, 'Perfil', ConditionFieldType::Text, false, 40);
        $resultField = $this->createResultField($parameter, 'Aliquota', ConditionFieldType::Number, true);
        $genericOutcome = $this->createOutcome($parameter, $resultField, 'Generico', '12');
        $specificOutcome = $this->createOutcome($parameter, $resultField, 'Especifico', '18');

        $this->client->request('POST', '/api/decision_rules', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameter),
                'name' => 'Regra generica',
                'active' => true,
                'validFrom' => '2026-01-01T08:00:00+00:00',
                'outcome' => $this->getIriFromResource($genericOutcome),
                'clauses' => [
                    [
                        'conditionId' => $baseCondition->getId(),
                        'operator' => 'greater_or_equal',
                        'comparisonValue' => '18',
                    ],
                ],
            ],
        ]);
        self::assertResponseStatusCodeSame(201);

        $this->client->request('POST', '/api/decision_rules', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameter),
                'name' => 'Regra especifica',
                'active' => true,
                'validFrom' => '2026-01-01T08:00:00+00:00',
                'outcome' => $this->getIriFromResource($specificOutcome),
                'clauses' => [
                    [
                        'conditionId' => $baseCondition->getId(),
                        'operator' => 'greater_or_equal',
                        'comparisonValue' => '18',
                    ],
                    [
                        'conditionId' => $detailCondition->getId(),
                        'operator' => 'equals',
                        'comparisonValue' => 'premium',
                    ],
                ],
            ],
        ]);
        self::assertResponseStatusCodeSame(201);

        $this->client->request('POST', '/api/decision_evaluations/resolve', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameterId' => $parameter->getId(),
                'values' => [
                    [
                        'conditionId' => $baseCondition->getId(),
                        'value' => 24,
                    ],
                    [
                        'conditionId' => $detailCondition->getId(),
                        'value' => 'premium',
                    ],
                ],
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains(['matched' => true]);
        self::assertStringContainsString('Regra especifica', (string) $this->client->getResponse()->toArray(false)['message']);
        self::assertStringContainsString('Especifico', (string) $this->client->getResponse()->toArray(false)['message']);
    }

    public function testResolveEvaluationRequiresMatchedConditionCountToEqualRuleSpecificConditionCount(): void
    {
        $parameter = $this->createParameter('Parametro com contador especifico');
        $condition = $this->createCondition($parameter, 'Estado', ConditionFieldType::Text, false, 10);
        $resultField = $this->createResultField($parameter, 'Aliquota', ConditionFieldType::Number, true);
        $outcome = $this->createOutcome($parameter, $resultField, 'Resultado MG', '12');
        $rule = $this->createRule($parameter, 'Regra contador divergente', $outcome, [
            [
                'conditionId' => $condition->getId(),
                'operator' => 'equals',
                'comparisonValue' => 'MG',
            ],
        ]);
        $rule->setSpecificConditionCount(2);
        $this->entityManager->flush();

        $this->client->request('POST', '/api/decision_evaluations/resolve', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameterId' => $parameter->getId(),
                'values' => [
                    [
                        'conditionId' => $condition->getId(),
                        'value' => 'MG',
                    ],
                ],
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains([
            'matched' => false,
            'message' => 'Nenhuma regra ativa correspondeu aos valores informados.',
        ]);
    }

    public function testListRulesCanFilterGenericOnesByMissingCondition(): void
    {
        $parameter = $this->createParameter('Parametro filtro generico');
        $otherParameter = $this->createParameter('Outro parametro');
        $stateCondition = $this->createCondition($parameter, 'Estado', ConditionFieldType::Text, false, 10);
        $cityCondition = $this->createCondition($parameter, 'Cidade', ConditionFieldType::Text, false, 20);
        $otherCondition = $this->createCondition($otherParameter, 'Cidade externa', ConditionFieldType::Text, false, 20);
        $resultField = $this->createResultField($parameter, 'Aliquota', ConditionFieldType::Number, true);
        $otherResultField = $this->createResultField($otherParameter, 'Aliquota externa', ConditionFieldType::Number, true);
        $genericOutcome = $this->createOutcome($parameter, $resultField, 'Generico', '12');
        $specificOutcome = $this->createOutcome($parameter, $resultField, 'Especifico', '17');
        $otherOutcome = $this->createOutcome($otherParameter, $otherResultField, 'Externo', '20');

        $this->createRule($parameter, 'Regra estado MG', $genericOutcome, [
            [
                'conditionId' => $stateCondition->getId(),
                'operator' => 'equals',
                'comparisonValue' => 'MG',
            ],
        ]);
        $this->createRule($parameter, 'Regra cidade BH', $specificOutcome, [
            [
                'conditionId' => $stateCondition->getId(),
                'operator' => 'equals',
                'comparisonValue' => 'MG',
            ],
            [
                'conditionId' => $cityCondition->getId(),
                'operator' => 'equals',
                'comparisonValue' => 'Belo Horizonte',
            ],
        ]);
        $this->createRule($otherParameter, 'Regra externa', $otherOutcome, [
            [
                'conditionId' => $otherCondition->getId(),
                'operator' => 'equals',
                'comparisonValue' => 'Outra cidade',
            ],
        ]);

        $this->client->request('GET', sprintf('/api/decision_rules?parameterId=%d&withoutConditionId=%d', $parameter->getId(), $cityCondition->getId()));

        self::assertResponseIsSuccessful();
        $response = $this->client->getResponse()->toArray(false);
        $items = $response['member'] ?? $response['hydra:member'] ?? [];

        self::assertCount(1, $items);
        self::assertSame('Regra estado MG', $items[0]['name'] ?? null);
    }

    public function testListRulesReturns422WhenMissingConditionFilterIsUsedWithoutParameter(): void
    {
        $this->client->request('GET', '/api/decision_rules?withoutConditionId=10');

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains([
            'description' => 'O filtro withoutConditionId exige o parameterId.',
        ]);
    }

    public function testResolveEvaluationPrefersManualPriorityOverCalculatedPriority(): void
    {
        $parameter = $this->createParameter('Parametro manual');
        $baseCondition = $this->createCondition($parameter, 'Idade', ConditionFieldType::Number, true, 10);
        $detailCondition = $this->createCondition($parameter, 'Perfil', ConditionFieldType::Text, false, 40);
        $resultField = $this->createResultField($parameter, 'Aliquota', ConditionFieldType::Number, true);
        $manualOutcome = $this->createOutcome($parameter, $resultField, 'Manual', '9');
        $calculatedOutcome = $this->createOutcome($parameter, $resultField, 'Calculada', '18');

        $this->client->request('POST', '/api/decision_rules', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameter),
                'name' => 'Regra manual',
                'priority' => 120,
                'active' => true,
                'validFrom' => '2026-01-01T08:00:00+00:00',
                'outcome' => $this->getIriFromResource($manualOutcome),
                'clauses' => [
                    [
                        'conditionId' => $baseCondition->getId(),
                        'operator' => 'greater_or_equal',
                        'comparisonValue' => '18',
                    ],
                ],
            ],
        ]);
        self::assertResponseStatusCodeSame(201);

        $this->client->request('POST', '/api/decision_rules', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameter' => $this->getIriFromResource($parameter),
                'name' => 'Regra calculada',
                'active' => true,
                'validFrom' => '2026-01-01T08:00:00+00:00',
                'outcome' => $this->getIriFromResource($calculatedOutcome),
                'clauses' => [
                    [
                        'conditionId' => $baseCondition->getId(),
                        'operator' => 'greater_or_equal',
                        'comparisonValue' => '18',
                    ],
                    [
                        'conditionId' => $detailCondition->getId(),
                        'operator' => 'equals',
                        'comparisonValue' => 'premium',
                    ],
                ],
            ],
        ]);
        self::assertResponseStatusCodeSame(201);

        $this->client->request('POST', '/api/decision_evaluations/resolve', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameterId' => $parameter->getId(),
                'values' => [
                    [
                        'conditionId' => $baseCondition->getId(),
                        'value' => 24,
                    ],
                    [
                        'conditionId' => $detailCondition->getId(),
                        'value' => 'premium',
                    ],
                ],
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains(['matched' => true]);
        self::assertStringContainsString('Regra manual', (string) $this->client->getResponse()->toArray(false)['message']);
        self::assertStringContainsString('Manual', (string) $this->client->getResponse()->toArray(false)['message']);
    }

    public function testResolveEvaluationReturnsArrayWhenResultFieldAllowsMultipleValues(): void
    {
        $parameter = $this->createParameter('Parametro multiplo');
        $condition = $this->createCondition($parameter, 'Categoria', ConditionFieldType::Text, true);
        $resultField = $this->createResultField($parameter, 'Beneficios', ConditionFieldType::Option, true, true, ['A', 'B', 'C']);
        $outcome = $this->createOutcome($parameter, $resultField, 'Combinacao multipla', ['A', 'C']);
        $this->createRule($parameter, 'Regra multipla', $outcome, [
            [
                'conditionId' => $condition->getId(),
                'operator' => 'equals',
                'comparisonValue' => 'premium',
            ],
        ]);

        $this->client->request('POST', '/api/decision_evaluations/resolve', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameterId' => $parameter->getId(),
                'values' => [
                    [
                        'conditionId' => $condition->getId(),
                        'value' => 'premium',
                    ],
                ],
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains(['matched' => true]);

        $response = $this->client->getResponse()->toArray(false);
        self::assertSame(['A', 'C'], $response['outputValues'][0]['value'] ?? null);
    }

    public function testResolveEvaluationMatchesRuleWhenConditionAllowsMultipleValues(): void
    {
        $parameter = $this->createParameter('Parametro condicao multipla');
        $condition = $this->createCondition($parameter, 'Perfis', ConditionFieldType::Option, true, 0, true, ['basico', 'premium', 'vip']);
        $resultField = $this->createResultField($parameter, 'Aliquota', ConditionFieldType::Number, true);
        $outcome = $this->createOutcome($parameter, $resultField, 'Perfil vip', '17');
        $this->createRule($parameter, 'Regra multi condicao', $outcome, [
            [
                'conditionId' => $condition->getId(),
                'operator' => 'contains',
                'comparisonValue' => ['vip'],
            ],
        ]);

        $this->client->request('POST', '/api/decision_evaluations/resolve', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameterId' => $parameter->getId(),
                'values' => [
                    [
                        'conditionId' => $condition->getId(),
                        'value' => ['basico', 'vip'],
                    ],
                ],
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains(['matched' => true]);
        self::assertStringContainsString('Regra multi condicao', (string) $this->client->getResponse()->toArray(false)['message']);
    }

    public function testDeleteConditionReturns422WhenConditionIsUsedByRule(): void
    {
        $parameter = $this->createParameter('Calculo');
        $condition = $this->createCondition($parameter, 'Idade', ConditionFieldType::Number, true);
        $resultField = $this->createResultField($parameter, 'Percentual', ConditionFieldType::Number, true);
        $outcome = $this->createOutcome($parameter, $resultField, 'Padrao', '12');
        $this->createRule($parameter, 'Maior de idade', $outcome, [
            [
                'conditionId' => $condition->getId(),
                'operator' => 'greater_or_equal',
                'comparisonValue' => '18',
            ],
        ]);

        $this->client->request('DELETE', $this->getIriFromResource($condition));

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains([
            'description' => 'Nao e possivel excluir uma condicao que ja esta em uso em regras.',
        ]);
    }

    public function testDeleteOutcomeReturns422WhenOutcomeIsUsedByRule(): void
    {
        $parameter = $this->createParameter('Apuracao');
        $condition = $this->createCondition($parameter, 'Pontuacao', ConditionFieldType::Number, false);
        $resultField = $this->createResultField($parameter, 'Aliquota', ConditionFieldType::Number, true);
        $outcome = $this->createOutcome($parameter, $resultField, 'Analise manual', '5');
        $this->createRule($parameter, 'Encaminhar', $outcome, [
            [
                'conditionId' => $condition->getId(),
                'operator' => 'greater_than',
                'comparisonValue' => '500',
            ],
        ]);

        $this->client->request('DELETE', $this->getIriFromResource($outcome));

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains([
            'description' => 'Nao e possivel excluir uma combinacao de resultados associada a regras.',
        ]);
    }

    public function testDeleteOutcomeReturns422WhenOutcomeIsUsedByEvaluationHistory(): void
    {
        $parameter = $this->createParameter('Fiscal');
        $resultField = $this->createResultField($parameter, 'Aliquota', ConditionFieldType::Number, true);
        $outcome = $this->createOutcome($parameter, $resultField, 'Reprovado', '9');
        $this->createEvaluation($parameter, $outcome);

        $this->client->request('DELETE', $this->getIriFromResource($outcome));

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains([
            'description' => 'Nao e possivel excluir uma combinacao de resultados associada ao historico de avaliacoes.',
        ]);
    }

    public function testDeleteResultFieldReturns422WhenFieldIsUsedByOutcome(): void
    {
        $parameter = $this->createParameter('Parametro de resultados');
        $resultField = $this->createResultField($parameter, 'Aliquota', ConditionFieldType::Number, true);
        $this->createOutcome($parameter, $resultField, 'Padrao', '12');

        $this->client->request('DELETE', $this->getIriFromResource($resultField));

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains([
            'description' => 'Nao e possivel excluir um campo de resultado associado a combinacoes de resultados.',
        ]);
    }

    public function testDeleteUnusedResultFieldReturns204(): void
    {
        $parameter = $this->createParameter('Parametro sem uso');
        $resultField = $this->createResultField($parameter, 'Aproveitamento', ConditionFieldType::Number, false);

        $this->client->request('DELETE', $this->getIriFromResource($resultField));

        self::assertResponseStatusCodeSame(204);
    }

    public function testResolveEvaluationReturns422WhenRequiredConditionIsMissing(): void
    {
        $parameter = $this->createParameter('Simulacao');
        $this->createCondition($parameter, 'Idade', ConditionFieldType::Number, true);
        $optionalCondition = $this->createCondition($parameter, 'Possui garantia', ConditionFieldType::Boolean, false);

        $this->client->request('POST', '/api/decision_evaluations/resolve', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameterId' => $parameter->getId(),
                'values' => [
                    [
                        'conditionId' => $optionalCondition->getId(),
                        'value' => true,
                    ],
                ],
            ],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains([
            'description' => 'A condicao obrigatoria "Idade" nao foi informada.',
        ]);
    }

    public function testResolveEvaluationReturns422WhenDependentListValueDoesNotBelongToParentCondition(): void
    {
        $parameter = $this->createParameter('Parametro cidade por estado');
        $stateCondition = $this->createCondition($parameter, 'Estado', ConditionFieldType::Text, true);

        $cityList = (new OptionList())
            ->setCode('CIDADES_DEPENDENTES')
            ->setName('Cidades dependentes')
            ->setDescription('Lista de cidades vinculadas por estado.');
        $this->entityManager->persist($cityList);
        $this->entityManager->persist(
            (new OptionListItem())
                ->setOptionList($cityList)
                ->setCode('BELO_HORIZONTE')
                ->setLabel('Belo Horizonte')
                ->setValue('BH')
                ->setParentValue('MG')
                ->setSortOrder(10)
                ->setActive(true)
        );

        $cityCondition = (new Condition())
            ->setParameter($parameter)
            ->setCode('CIDADE')
            ->setName('Cidade')
            ->setFieldType(ConditionFieldType::Option)
            ->setSourceType(FieldSourceType::List)
            ->setOptionList($cityList)
            ->setDependsOnCondition($stateCondition)
            ->setRequired(false)
            ->setMultipleValues(false)
            ->setWeight(0)
            ->setOptions([])
            ->setDescription('Cidade vinculada ao estado.');
        $this->entityManager->persist($cityCondition);
        $this->entityManager->flush();

        $this->client->request('POST', '/api/decision_evaluations/resolve', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameterId' => $parameter->getId(),
                'values' => [
                    [
                        'conditionId' => $stateCondition->getId(),
                        'value' => 'SP',
                    ],
                    [
                        'conditionId' => $cityCondition->getId(),
                        'value' => 'BH',
                    ],
                ],
            ],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains([
            'description' => 'O valor informado para a condicao "Cidade" nao pertence ao valor informado em "Estado".',
        ]);
    }

    public function testResolveEvaluationReturns422WhenCrossValidationRejectsResultValue(): void
    {
        $parameter = $this->createParameter('Parametro validacao cruzada');
        $stateCondition = $this->createCondition($parameter, 'Estado', ConditionFieldType::Text, true);
        $taxResultField = $this->createResultField($parameter, 'Aliquota', ConditionFieldType::Number, true);
        $outcome = $this->createOutcome($parameter, $taxResultField, 'Aliquota invalida para MG', 17);
        $this->createRule($parameter, 'Regra MG com aliquota invalida', $outcome, [
            [
                'conditionId' => $stateCondition->getId(),
                'operator' => 'equals',
                'comparisonValue' => 'MG',
            ],
        ]);

        $validationRule = (new ValueValidationRule())
            ->setParameter($parameter)
            ->setCode('VALIDA_ALIQUOTA_MG')
            ->setName('Valida aliquota MG')
            ->setMessage('Para MG, a aliquota deve ser 12 ou 18.')
            ->setCriteria([
                [
                    'sourceType' => 'condition',
                    'sourceId' => $stateCondition->getId(),
                    'operator' => 'equals',
                    'value' => 'MG',
                ],
            ])
            ->setTargetType(ValueValidationRule::TARGET_RESULT)
            ->setTargetResultField($taxResultField)
            ->setAllowedValues([12, 18]);
        $this->entityManager->persist($validationRule);
        $this->entityManager->flush();

        $this->client->request('POST', '/api/decision_evaluations/resolve', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameterId' => $parameter->getId(),
                'values' => [
                    [
                        'conditionId' => $stateCondition->getId(),
                        'value' => 'MG',
                    ],
                ],
            ],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains([
            'description' => 'Para MG, a aliquota deve ser 12 ou 18.',
        ]);
    }

    public function testResolveEvaluationPersistsRuleLookupAuditLog(): void
    {
        $parameter = $this->createParameter('Parametro auditoria busca');
        $condition = $this->createCondition($parameter, 'Estado', ConditionFieldType::Text, true);
        $resultField = $this->createResultField($parameter, 'Aliquota', ConditionFieldType::Number, true);
        $outcome = $this->createOutcome($parameter, $resultField, 'Aliquota MG', 18);
        $rule = $this->createRule($parameter, 'Regra MG auditada', $outcome, [
            [
                'conditionId' => $condition->getId(),
                'operator' => 'equals',
                'comparisonValue' => 'MG',
            ],
        ]);

        $this->client->request('POST', '/api/decision_evaluations/resolve', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameterId' => $parameter->getId(),
                'values' => [
                    [
                        'conditionId' => $condition->getId(),
                        'value' => 'MG',
                    ],
                ],
            ],
        ]);

        self::assertResponseStatusCodeSame(201);

        $audit = $this->entityManager->getConnection()->fetchAssociative(
            'SELECT parameter_id, rule_id, lookup_source, matched, details FROM rule_lookup_audit_log WHERE parameter_id = :parameterId ORDER BY id DESC LIMIT 1',
            ['parameterId' => $parameter->getId()]
        );

        self::assertIsArray($audit);
        self::assertSame((int) $parameter->getId(), (int) $audit['parameter_id']);
        self::assertSame((int) $rule->getId(), (int) $audit['rule_id']);
        self::assertContains($audit['lookup_source'], ['plpgsql', 'sql_fallback', 'cache']);
        self::assertTrue((bool) $audit['matched']);
        self::assertStringContainsString((string) $rule->getId(), (string) $audit['details']);
    }

    public function testResolveEvaluationMatchesRuleWhenParameterConditionValueReferencesRuleOfReferencedParameter(): void
    {
        $referencedParameter = $this->createParameter('Parametro origem');
        $referencedCondition = $this->createCondition($referencedParameter, 'Estado', ConditionFieldType::Text, true);
        $referencedResultField = $this->createResultField($referencedParameter, 'Faixa', ConditionFieldType::Text, true);
        $referencedOutcome = $this->createOutcome($referencedParameter, $referencedResultField, 'Faixa MG', 'MG');
        $referencedRule = $this->createRule($referencedParameter, 'Regra MG origem', $referencedOutcome, [
            [
                'conditionId' => $referencedCondition->getId(),
                'operator' => 'equals',
                'comparisonValue' => 'MG',
            ],
        ]);

        $parameter = $this->createParameter('Parametro destino');
        $parameterCondition = $this->createCondition(
            $parameter,
            'Regra do parametro origem',
            ConditionFieldType::Parameter,
            true,
            referencedParameter: $referencedParameter
        );
        $resultField = $this->createResultField($parameter, 'Aliquota', ConditionFieldType::Number, true);
        $outcome = $this->createOutcome($parameter, $resultField, 'Aliquota MG', '18');
        $this->createRule($parameter, 'Regra dependente do parametro', $outcome, [
            [
                'conditionId' => $parameterCondition->getId(),
                'operator' => 'equals',
                'comparisonValue' => $referencedRule->getId(),
            ],
        ]);

        $this->client->request('POST', '/api/decision_evaluations/resolve', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameterId' => $parameter->getId(),
                'values' => [
                    [
                        'conditionId' => $parameterCondition->getId(),
                        'value' => $referencedRule->getId(),
                    ],
                ],
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains(['matched' => true]);
        self::assertStringContainsString('Regra dependente do parametro', (string) $this->client->getResponse()->toArray(false)['message']);
    }

    public function testResolveEvaluationPersistsMatchedHistoryAndOutputValues(): void
    {
        $parameter = $this->createParameter('Tributo');
        $condition = $this->createCondition($parameter, 'Idade', ConditionFieldType::Number, true);
        $resultFieldA = $this->createResultField($parameter, 'Percentual de imposto', ConditionFieldType::Number, true);
        $resultFieldB = $this->createResultField($parameter, 'Percentual de aproveitamento', ConditionFieldType::Number, true);
        $outcome = $this->createOutcome($parameter, $resultFieldA, 'Combinacao adulta', '18', [
            ['resultFieldId' => $resultFieldB->getId(), 'value' => '65'],
        ]);
        $rule = $this->createRule($parameter, 'Maior de idade', $outcome, [
            [
                'conditionId' => $condition->getId(),
                'operator' => 'greater_or_equal',
                'comparisonValue' => '18',
            ],
        ], priority: 300);

        $this->client->request('POST', '/api/decision_evaluations/resolve', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'parameterId' => $parameter->getId(),
                'values' => [
                    [
                        'conditionId' => $condition->getId(),
                        'value' => 24,
                    ],
                ],
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains([
            'matched' => true,
            'message' => 'A regra "Maior de idade" foi satisfeita e apontou a combinacao de resultados "Combinacao adulta".',
        ]);

        /** @var DecisionEvaluationRepository $repository */
        $repository = $this->entityManager->getRepository(DecisionEvaluation::class);
        $savedEvaluation = $repository->findOneBy([]);

        self::assertNotNull($savedEvaluation);
        self::assertSame($parameter->getId(), $savedEvaluation->getParameter()?->getId());
        self::assertTrue($savedEvaluation->isMatched());
        self::assertSame($rule->getId(), $savedEvaluation->getMatchedRule()?->getId());
        self::assertSame($outcome->getId(), $savedEvaluation->getMatchedOutcome()?->getId());
        self::assertEquals([
            [
                'resultFieldId' => $resultFieldA->getId(),
                'resultFieldName' => 'Percentual de imposto',
                'resultFieldCode' => $resultFieldA->getCode(),
                'value' => 18.0,
            ],
            [
                'resultFieldId' => $resultFieldB->getId(),
                'resultFieldName' => 'Percentual de aproveitamento',
                'resultFieldCode' => $resultFieldB->getCode(),
                'value' => 65.0,
            ],
        ], $savedEvaluation->getOutputValues());
    }

    private function createParameter(string $name): Parameter
    {
        $parameter = (new Parameter())
            ->setCode($this->buildCode($name))
            ->setName($name)
            ->setDescription(sprintf('Parametro de teste para %s.', $name));

        $this->entityManager->persist($parameter);
        $this->entityManager->flush();

        return $parameter;
    }

    private function createSubscriber(string $name): Subscriber
    {
        $tenant = (new SystemTenant())
            ->setCustomCode($this->buildCode($name))
            ->setName($name)
            ->setDescription(sprintf('Tenant de teste para %s.', $name));

        $subscriber = (new Subscriber())
            ->setCode($this->buildCode($name))
            ->setName($name)
            ->setActive(true)
            ->setDescription(sprintf('Assinante de teste para %s.', $name))
            ->setSystemTenant($tenant);

        $this->entityManager->persist($tenant);
        $this->entityManager->persist($subscriber);
        $this->entityManager->flush();

        return $subscriber;
    }

    private function createSystemSetting(string $code, string $value): SystemSetting
    {
        $setting = (new SystemSetting())
            ->setCode($code)
            ->setName($code)
            ->setValue($value);

        $this->entityManager->persist($setting);
        $this->entityManager->flush();

        return $setting;
    }

    private function createParameterGroup(string $name): ParameterGroup
    {
        $parameterGroup = (new ParameterGroup())
            ->setCode($this->buildCode($name))
            ->setName($name)
            ->setDescription(sprintf('Grupo geral de teste para %s.', $name));

        $this->entityManager->persist($parameterGroup);
        $this->entityManager->flush();

        return $parameterGroup;
    }

    private function createOptionList(string $name): OptionList
    {
        $optionList = (new OptionList())
            ->setCode($this->buildCode($name))
            ->setName($name)
            ->setDescription(sprintf('Lista global de teste para %s.', $name));

        $this->entityManager->persist($optionList);
        $this->entityManager->flush();

        return $optionList;
    }

    private function createDatabaseRepository(string $name): DatabaseRepository
    {
        $repository = (new DatabaseRepository())
            ->setCode($this->buildCode($name))
            ->setName($name)
            ->setDescription(sprintf('Repositorio global de teste para %s.', $name))
            ->setDriver('pdo_pgsql')
            ->setHost('localhost')
            ->setPort(5432)
            ->setDatabaseName('motor_testes')
            ->setSchemaName('public')
            ->setUsername('tester')
            ->setPassword('secret');

        $this->entityManager->persist($repository);
        $this->entityManager->flush();

        return $repository;
    }

    private function createApiRepository(string $name): ApiRepository
    {
        $repository = (new ApiRepository())
            ->setCode($this->buildCode($name))
            ->setName($name)
            ->setDescription(sprintf('Repositorio API global de teste para %s.', $name))
            ->setBaseUrl('https://integracao.local/' . strtolower(str_replace(' ', '-', $name)))
            ->setAuthType('none')
            ->setHeaders([]);

        $this->entityManager->persist($repository);
        $this->entityManager->flush();

        return $repository;
    }

    private function createDataSource(DatabaseRepository $repository, string $name): DataSource
    {
        $dataSource = (new DataSource())
            ->setCode($this->buildCode($name))
            ->setName($name)
            ->setDescription(sprintf('Fonte global de teste para %s.', $name))
            ->setDatabaseRepository($repository)
            ->setApiRepository(null)
            ->setSqlQuery('select id, nome from tabela_teste')
            ->setRootTag(null)
            ->setLabelTag(null)
            ->setValueTag(null)
            ->setExtraTags([]);

        $this->entityManager->persist($dataSource);
        $this->entityManager->flush();

        return $dataSource;
    }

    private function createApiDataSource(ApiRepository $repository, string $name): DataSource
    {
        $dataSource = (new DataSource())
            ->setCode($this->buildCode($name))
            ->setName($name)
            ->setDescription(sprintf('Fonte API global de teste para %s.', $name))
            ->setDatabaseRepository(null)
            ->setApiRepository($repository)
            ->setSqlQuery(null)
            ->setRootTag('items')
            ->setLabelTag('descricao')
            ->setValueTag('codigo')
            ->setExtraTags(['status']);

        $this->entityManager->persist($dataSource);
        $this->entityManager->flush();

        return $dataSource;
    }

    private function createCondition(
        Parameter $parameter,
        string $name,
        ConditionFieldType $fieldType,
        bool $required,
        int $weight = 0,
        bool $multipleValues = false,
        array $options = [],
        ?Parameter $referencedParameter = null,
    ): Condition
    {
        $optionList = null;
        if (ConditionFieldType::Option === $fieldType) {
            $optionList = (new OptionList())
                ->setCode($this->buildCode($name . ' lista'))
                ->setName($name . ' lista')
                ->setDescription(sprintf('Lista global de teste para %s.', $name));
            $this->entityManager->persist($optionList);

            foreach (array_values($options) as $index => $value) {
                $item = (new OptionListItem())
                    ->setOptionList($optionList)
                    ->setCode($this->buildCode($name . ' ' . (string) $value))
                    ->setLabel((string) $value)
                    ->setValue((string) $value)
                    ->setSortOrder(($index + 1) * 10)
                    ->setActive(true);
                $this->entityManager->persist($item);
            }
        }

        $condition = (new Condition())
            ->setParameter($parameter)
            ->setCode($this->buildCode($name))
            ->setName($name)
            ->setFieldType($fieldType)
            ->setSourceType(ConditionFieldType::Option === $fieldType ? FieldSourceType::List : FieldSourceType::Manual)
            ->setOptionList($optionList)
            ->setReferencedParameter($referencedParameter)
            ->setRequired($required)
            ->setMultipleValues($multipleValues)
            ->setWeight($weight)
            ->setOptions(ConditionFieldType::Option === $fieldType ? [] : $options)
            ->setDescription(sprintf('Condicao de teste para %s.', $name));

        $this->entityManager->persist($condition);
        $this->entityManager->flush();

        return $condition;
    }

    private function createResultField(
        Parameter $parameter,
        string $name,
        ConditionFieldType $fieldType,
        bool $required,
        bool $multipleValues = false,
        array $options = [],
    ): ResultField
    {
        $resultField = (new ResultField())
            ->setParameter($parameter)
            ->setCode($this->buildCode($name))
            ->setName($name)
            ->setFieldType($fieldType)
            ->setSourceType(FieldSourceType::Manual)
            ->setRequired($required)
            ->setMultipleValues($multipleValues)
            ->setOptions($options)
            ->setDescription(sprintf('Campo de resultado para %s.', $name));

        $this->entityManager->persist($resultField);
        $this->entityManager->flush();

        return $resultField;
    }

    private function createOutcome(Parameter $parameter, ResultField $resultField, string $name, mixed $value, array $extraValues = []): Outcome
    {
        $outcome = (new Outcome())
            ->setParameter($parameter)
            ->setCode($this->buildCode($name))
            ->setName($name)
            ->setDescription(sprintf('Combinacao de teste para %s.', $name))
            ->setResultValues(array_merge([
                [
                    'resultFieldId' => $resultField->getId(),
                    'value' => $value,
                ],
            ], $extraValues));

        $this->entityManager->persist($outcome);
        $this->entityManager->flush();

        return $outcome;
    }

    private function createRule(
        Parameter $parameter,
        string $name,
        Outcome $outcome,
        array $clauses,
        int $priority = 100,
        ?\DateTimeImmutable $validFrom = null,
        ?\DateTimeImmutable $validUntil = null,
    ): DecisionRule
    {
        $specificConditionIds = [];
        foreach ($clauses as $clause) {
            $conditionId = (int) ($clause['conditionId'] ?? 0);
            if ($conditionId > 0) {
                $specificConditionIds[$conditionId] = true;
            }
        }

        $rule = (new DecisionRule())
            ->setParameter($parameter)
            ->setName($name)
            ->setDescription(sprintf('Regra de teste para %s.', $name))
            ->setPriority($priority)
            ->setCalculatedPriority($priority)
            ->setConsideredPriority($priority)
            ->setSpecificConditionCount(count($specificConditionIds))
            ->setActive(true)
            ->setValidFrom($validFrom ?? new \DateTimeImmutable('-1 day'))
            ->setValidUntil($validUntil)
            ->setOutcome($outcome)
            ->setClauses($clauses);

        foreach ($rule->getRuleClauses() as $ruleClause) {
            $condition = $this->entityManager->getRepository(Condition::class)->find($ruleClause->getConditionId());
            if ($condition instanceof Condition) {
                $ruleClause->applyTypedComparisonValue($condition->getFieldType());
            }
        }

        $this->entityManager->persist($rule);
        $this->entityManager->flush();

        return $rule;
    }

    private function createEvaluation(Parameter $parameter, Outcome $outcome, ?DecisionRule $rule = null): DecisionEvaluation
    {
        $evaluation = (new DecisionEvaluation())
            ->setParameter($parameter)
            ->setInputValues([
                [
                    'conditionId' => 1,
                    'conditionName' => 'Exemplo',
                    'value' => 'teste',
                ],
            ])
            ->setOutputValues([
                [
                    'resultFieldId' => 1,
                    'resultFieldName' => 'Aliquota',
                    'resultFieldCode' => 'ALIQUOTA',
                    'value' => 9.0,
                ],
            ])
            ->setMatched(true)
            ->setMatchedRule($rule)
            ->setMatchedOutcome($outcome)
            ->setMessage('Historico de teste.');

        $this->entityManager->persist($evaluation);
        $this->entityManager->flush();

        return $evaluation;
    }

    private function assertFirstViolation(string $propertyPath, string $message): void
    {
        $response = $this->client->getResponse()->toArray(false);

        self::assertArrayHasKey('violations', $response);
        self::assertNotEmpty($response['violations']);
        self::assertSame($propertyPath, $response['violations'][0]['propertyPath'] ?? null);
        self::assertSame($message, $response['violations'][0]['message'] ?? null);
        self::assertStringContainsString($message, (string) ($response['description'] ?? $response['detail'] ?? ''));
    }

    private function buildCode(string $value): string
    {
        $normalized = iconv('UTF-8', 'ASCII//TRANSLIT', $value) ?: $value;
        $normalized = strtoupper($normalized);
        $normalized = preg_replace('/[^A-Z0-9]+/', '_', $normalized) ?: 'ITEM';
        $normalized = trim($normalized, '_');

        return $normalized . '_' . substr(md5($value . microtime(true)), 0, 6);
    }
}
