<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\ResultField;
use App\Entity\SynchronizationPending;
use App\Service\SynchronizationPendingService;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class ResultFieldPersistProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly SynchronizationPendingService $synchronizationPendingService,
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private readonly ProcessorInterface $persistProcessor,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        $isNew = $data instanceof ResultField && null === $data->getId();
        $result = $this->persistProcessor->process($data, $operation, $uriVariables, $context);

        if ($data instanceof ResultField && null !== $data->getParameter()) {
            $this->synchronizationPendingService->createForParameterChange(
                $data->getParameter(),
                'result_field',
                $isNew ? SynchronizationPending::OPERATION_CREATE : SynchronizationPending::OPERATION_UPDATE,
                'result_field',
                $data->getId(),
                [
                    'code' => $data->getCode(),
                    'name' => $data->getName(),
                        'fieldType' => $data->getFieldType()->value,
                        'sourceType' => $data->getSourceType()->value,
                        'optionListCode' => $data->getOptionList()?->getCode(),
                        'dataSourceCode' => $data->getDataSource()?->getCode(),
                        'required' => $data->isRequired(),
                        'multipleValues' => $data->isMultipleValues(),
                        'options' => $data->getOptions(),
                        'description' => $data->getDescription(),
                        'structureVersionId' => $data->getStructureVersion()?->getId(),
                        'structureVersionNumber' => $data->getStructureVersion()?->getVersionNumber(),
                    ],
                    $data->getStructureVersion(),
                );
        }

        return $result;
    }
}
