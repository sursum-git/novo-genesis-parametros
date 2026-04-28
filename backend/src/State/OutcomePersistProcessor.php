<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Outcome;
use App\Entity\ResultField;
use App\Entity\SynchronizationPending;
use App\Exception\BusinessRuleViolationException;
use App\Service\DecisionEngineIntegrityService;
use App\Service\SynchronizationPendingService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class OutcomePersistProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly DecisionEngineIntegrityService $decisionEngineIntegrityService,
        private readonly SynchronizationPendingService $synchronizationPendingService,
        private readonly EntityManagerInterface $entityManager,
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private readonly ProcessorInterface $persistProcessor,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        $isNew = $data instanceof Outcome && null === $data->getId();
        if ($data instanceof Outcome) {
            try {
                $this->decisionEngineIntegrityService->assertOutcomeCanBePersisted($data);
            } catch (BusinessRuleViolationException $exception) {
                throw new UnprocessableEntityHttpException($exception->getMessage(), $exception);
            }
        }

        $result = $this->persistProcessor->process($data, $operation, $uriVariables, $context);

        if ($data instanceof Outcome && null !== $data->getParameter()) {
            $this->synchronizationPendingService->createForParameterChange(
                $data->getParameter(),
                'outcome',
                $isNew ? SynchronizationPending::OPERATION_CREATE : SynchronizationPending::OPERATION_UPDATE,
                'outcome',
                $data->getId(),
                    [
                        'code' => $data->getCode(),
                        'name' => $data->getName(),
                        'description' => $data->getDescription(),
                        'resultValues' => $data->getResultValues(),
                        'resultValuesByCode' => $this->buildResultValuesByCode($data),
                    ],
                );
        }

        return $result;
    }

    /**
     * @return array<int, array{resultFieldCode:string, value:mixed}>
     */
    private function buildResultValuesByCode(Outcome $outcome): array
    {
        $values = [];
        foreach ($outcome->getResultValues() as $item) {
            if (!is_array($item)) {
                continue;
            }

            $resultField = $this->entityManager->getRepository(ResultField::class)->find($item['resultFieldId'] ?? null);
            if (!$resultField instanceof ResultField) {
                continue;
            }

            $values[] = [
                'resultFieldCode' => $resultField->getCode(),
                'value' => $item['value'] ?? null,
            ];
        }

        return $values;
    }
}
