<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\DatabaseRepository;
use App\Exception\BusinessRuleViolationException;
use App\Service\DecisionEngineIntegrityService;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class DatabaseRepositoryDeleteProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly DecisionEngineIntegrityService $decisionEngineIntegrityService,
        #[Autowire(service: 'api_platform.doctrine.orm.state.remove_processor')]
        private readonly ProcessorInterface $removeProcessor,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        if ($data instanceof DatabaseRepository) {
            try {
                $this->decisionEngineIntegrityService->assertDatabaseRepositoryCanBeDeleted($data);
            } catch (BusinessRuleViolationException $exception) {
                throw new UnprocessableEntityHttpException($exception->getMessage(), $exception);
            }
        }

        return $this->removeProcessor->process($data, $operation, $uriVariables, $context);
    }
}
