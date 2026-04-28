<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\ParameterStructureVersion;
use App\Entity\SynchronizationPending;
use App\Service\SynchronizationPendingService;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class ParameterStructureVersionPersistProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly SynchronizationPendingService $synchronizationPendingService,
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private readonly ProcessorInterface $persistProcessor,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        $isNew = $data instanceof ParameterStructureVersion && null === $data->getId();
        $result = $this->persistProcessor->process($data, $operation, $uriVariables, $context);

        if ($data instanceof ParameterStructureVersion && null !== $data->getParameter()) {
            $this->synchronizationPendingService->createForParameterChange(
                $data->getParameter(),
                'parameter_structure_version',
                $isNew ? SynchronizationPending::OPERATION_CREATE : SynchronizationPending::OPERATION_UPDATE,
                'parameter_structure_version',
                $data->getId(),
                [
                    'versionNumber' => $data->getVersionNumber(),
                    'reason' => $data->getReason(),
                    'description' => $data->getDescription(),
                ],
                $data,
            );
        }

        return $result;
    }
}
