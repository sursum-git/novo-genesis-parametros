<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Condition;
use App\Entity\DecisionRule;
use App\Entity\Outcome;
use App\Entity\Parameter;
use App\Entity\ResultField;
use App\Entity\SynchronizationPending;
use App\Service\SubscriberPendingApplier;
use App\Service\SubscriberSyncPullService;
use App\Tests\Api\FunctionalApiTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class SubscriberSyncPullServiceTest extends FunctionalApiTestCase
{
    public function testPullsPendingsFromCentralAppliesLocallyAndNotifiesApplied(): void
    {
        $notifiedUrls = [];
        $pendingItems = [
            [
                'id' => 1,
                'status' => SynchronizationPending::STATUS_PENDING,
                'sourceObjectType' => 'parameter',
                'payload' => [
                    'code' => 'PARAM_SYNC_LOCAL',
                    'name' => 'Parametro sincronizado local',
                    'parameterType' => 'fiscal',
                    'ruleLookupCacheEnabled' => true,
                ],
            ],
            [
                'id' => 2,
                'status' => SynchronizationPending::STATUS_PENDING,
                'sourceObjectType' => 'parameter_structure_version',
                'payload' => [
                    'parameterCode' => 'PARAM_SYNC_LOCAL',
                    'versionNumber' => 1,
                    'reason' => 'Carga inicial',
                ],
            ],
            [
                'id' => 3,
                'status' => SynchronizationPending::STATUS_PENDING,
                'sourceObjectType' => 'condition',
                'payload' => [
                    'parameterCode' => 'PARAM_SYNC_LOCAL',
                    'structureVersionNumber' => 1,
                    'code' => 'ESTADO',
                    'name' => 'Estado',
                    'fieldType' => 'text',
                    'sourceType' => 'manual',
                    'required' => true,
                    'weight' => 10,
                ],
            ],
            [
                'id' => 4,
                'status' => SynchronizationPending::STATUS_PENDING,
                'sourceObjectType' => 'result_field',
                'payload' => [
                    'parameterCode' => 'PARAM_SYNC_LOCAL',
                    'structureVersionNumber' => 1,
                    'code' => 'ALIQUOTA',
                    'name' => 'Aliquota',
                    'fieldType' => 'number',
                    'sourceType' => 'manual',
                    'required' => true,
                ],
            ],
            [
                'id' => 5,
                'status' => SynchronizationPending::STATUS_PENDING,
                'sourceObjectType' => 'outcome',
                'payload' => [
                    'parameterCode' => 'PARAM_SYNC_LOCAL',
                    'code' => 'ALIQUOTA_MG',
                    'name' => 'Aliquota MG',
                    'resultValuesByCode' => [
                        ['resultFieldCode' => 'ALIQUOTA', 'value' => 18],
                    ],
                ],
            ],
            [
                'id' => 6,
                'status' => SynchronizationPending::STATUS_PENDING,
                'sourceObjectType' => 'decision_rule',
                'payload' => [
                    'parameterCode' => 'PARAM_SYNC_LOCAL',
                    'structureVersionNumber' => 1,
                    'name' => 'Regra MG',
                    'ruleVersion' => 1,
                    'validFrom' => '2026-01-01T00:00:00+00:00',
                    'outcomeCode' => 'ALIQUOTA_MG',
                    'calculatedPriority' => 10,
                    'consideredPriority' => 10,
                    'specificConditionCount' => 1,
                    'clausesByCode' => [
                        ['conditionCode' => 'ESTADO', 'operator' => 'equals', 'comparisonValue' => 'MG'],
                    ],
                ],
            ],
        ];

        $httpClient = new MockHttpClient(function (string $method, string $url) use ($pendingItems, &$notifiedUrls): MockResponse {
            if ('GET' === $method) {
                return new MockResponse(json_encode(['items' => $pendingItems], JSON_THROW_ON_ERROR));
            }

            $notifiedUrls[] = $url;

            return new MockResponse(json_encode(['status' => 'ok'], JSON_THROW_ON_ERROR));
        });

        $service = new SubscriberSyncPullService($httpClient, new SubscriberPendingApplier($this->entityManager));
        $summary = $service->synchronize('https://central.example.com/api', 'CLIENTE_001');

        self::assertSame(6, $summary['total']);
        self::assertSame(6, $summary['applied']);
        self::assertSame(0, $summary['errors']);
        self::assertCount(6, $notifiedUrls);
        self::assertContains('https://central.example.com/api/subscriber_sync/pending/6/applied', $notifiedUrls);

        $parameter = $this->entityManager->getRepository(Parameter::class)->findOneBy(['code' => 'PARAM_SYNC_LOCAL']);
        self::assertInstanceOf(Parameter::class, $parameter);
        self::assertInstanceOf(Condition::class, $this->entityManager->getRepository(Condition::class)->findOneBy(['parameter' => $parameter, 'code' => 'ESTADO']));
        self::assertInstanceOf(ResultField::class, $this->entityManager->getRepository(ResultField::class)->findOneBy(['parameter' => $parameter, 'code' => 'ALIQUOTA']));
        self::assertInstanceOf(Outcome::class, $this->entityManager->getRepository(Outcome::class)->findOneBy(['parameter' => $parameter, 'code' => 'ALIQUOTA_MG']));
        self::assertInstanceOf(DecisionRule::class, $this->entityManager->getRepository(DecisionRule::class)->findOneBy(['parameter' => $parameter, 'name' => 'Regra MG']));
    }
}
