<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Parameter;
use App\Entity\SynchronizationPending;
use App\Service\RuleLookupCacheInvalidator;
use App\Service\SynchronizationPendingService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class ParameterPersistProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly SynchronizationPendingService $synchronizationPendingService,
        private readonly RuleLookupCacheInvalidator $ruleLookupCacheInvalidator,
        private readonly EntityManagerInterface $entityManager,
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private readonly ProcessorInterface $persistProcessor,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        $isNew = $data instanceof Parameter && null === $data->getId();
        $cacheWasEnabled = true;
        if ($data instanceof Parameter && !$isNew) {
            $originalData = $this->entityManager->getUnitOfWork()->getOriginalEntityData($data);
            $cacheWasEnabled = (bool) ($originalData['ruleLookupCacheEnabled'] ?? true);
        }

        $result = $this->persistProcessor->process($data, $operation, $uriVariables, $context);

        if ($data instanceof Parameter) {
            if ($cacheWasEnabled && !$data->isRuleLookupCacheEnabled()) {
                $this->ruleLookupCacheInvalidator->invalidateParameter($data, 'cache desabilitado no parametro');
            }

            $this->synchronizationPendingService->createForParameterChange(
                $data,
                'parameter',
                $isNew ? SynchronizationPending::OPERATION_CREATE : SynchronizationPending::OPERATION_UPDATE,
                'parameter',
                $data->getId(),
                [
                    'code' => $data->getCode(),
                    'name' => $data->getName(),
                    'parameterType' => $data->getParameterType(),
                    'ruleLookupCacheEnabled' => $data->isRuleLookupCacheEnabled(),
                    'description' => $data->getDescription(),
                ],
            );
        }

        return $result;
    }
}
