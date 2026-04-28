<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\DecisionRule;
use App\Exception\BusinessRuleViolationException;
use App\Service\DecisionEngineIntegrityService;
use App\Service\RuleLookupCacheInvalidator;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class DecisionRuleDeleteProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly DecisionEngineIntegrityService $decisionEngineIntegrityService,
        private readonly RuleLookupCacheInvalidator $ruleLookupCacheInvalidator,
        #[Autowire(service: 'api_platform.doctrine.orm.state.remove_processor')]
        private readonly ProcessorInterface $removeProcessor,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        $parameter = null;
        if ($data instanceof DecisionRule) {
            $parameter = $data->getParameter();
            try {
                $this->decisionEngineIntegrityService->assertRuleCanBeDeleted($data);
            } catch (BusinessRuleViolationException $exception) {
                throw new UnprocessableEntityHttpException($exception->getMessage(), $exception);
            }
        }

        $result = $this->removeProcessor->process($data, $operation, $uriVariables, $context);
        $this->ruleLookupCacheInvalidator->invalidateParameter($parameter);

        return $result;
    }
}
