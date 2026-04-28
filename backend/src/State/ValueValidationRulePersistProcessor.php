<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\ValueValidationRule;
use App\Entity\SynchronizationPending;
use App\Exception\BusinessRuleViolationException;
use App\Service\DecisionEngineIntegrityService;
use App\Service\SynchronizationPendingService;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class ValueValidationRulePersistProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly DecisionEngineIntegrityService $decisionEngineIntegrityService,
        private readonly SynchronizationPendingService $synchronizationPendingService,
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private readonly ProcessorInterface $persistProcessor,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        $isNew = $data instanceof ValueValidationRule && null === $data->getId();
        if ($data instanceof ValueValidationRule) {
            try {
                $this->decisionEngineIntegrityService->assertValueValidationRuleCanBePersisted($data);
            } catch (BusinessRuleViolationException $exception) {
                throw new UnprocessableEntityHttpException($exception->getMessage(), $exception);
            }
        }

        $result = $this->persistProcessor->process($data, $operation, $uriVariables, $context);

        if ($data instanceof ValueValidationRule && null !== $data->getParameter()) {
            $this->synchronizationPendingService->createForParameterChange(
                $data->getParameter(),
                'value_validation_rule',
                $isNew ? SynchronizationPending::OPERATION_CREATE : SynchronizationPending::OPERATION_UPDATE,
                'value_validation_rule',
                $data->getId(),
                [
                    'code' => $data->getCode(),
                    'name' => $data->getName(),
                    'targetType' => $data->getTargetType(),
                    'active' => $data->isActive(),
                ],
            );
        }

        return $result;
    }
}
