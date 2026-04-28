<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Repository\ConditionRepository;
use App\Repository\DecisionRuleRepository;
use App\Repository\ParameterRepository;
use App\Validation\DecisionRuleMessages;
use App\Validation\ValidationMessages;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class DecisionRuleCollectionProvider implements ProviderInterface
{
    public function __construct(
        private readonly DecisionRuleRepository $decisionRuleRepository,
        private readonly ParameterRepository $parameterRepository,
        private readonly ConditionRepository $conditionRepository,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $request = $context['request'] ?? null;
        if (!$request instanceof Request) {
            return $this->decisionRuleRepository->findAllOrdered();
        }

        $parameterId = $this->readPositiveIntFilter($request, 'parameterId');
        $withoutConditionId = $this->readPositiveIntFilter($request, 'withoutConditionId');

        if (null === $parameterId) {
            if (null !== $withoutConditionId) {
                throw new UnprocessableEntityHttpException(DecisionRuleMessages::FILTER_PARAMETER_REQUIRED);
            }

            return $this->decisionRuleRepository->findAllOrdered();
        }

        $parameter = $this->parameterRepository->find($parameterId);
        if (null === $parameter) {
            throw new UnprocessableEntityHttpException(DecisionRuleMessages::FILTER_PARAMETER_NOT_FOUND);
        }

        if (null === $withoutConditionId) {
            return $this->decisionRuleRepository->findByParameterOrdered($parameter);
        }

        if (!$this->conditionRepository->existsByIdForParameter($withoutConditionId, $parameter)) {
            throw new UnprocessableEntityHttpException(DecisionRuleMessages::FILTER_CONDITION_NOT_IN_PARAMETER);
        }

        return $this->decisionRuleRepository->findByParameterWithoutCondition($parameter, $withoutConditionId);
    }

    private function readPositiveIntFilter(Request $request, string $name): ?int
    {
        $rawValue = $request->query->get($name);
        if (null === $rawValue || '' === $rawValue) {
            return null;
        }

        $value = filter_var($rawValue, \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (false === $value) {
            throw new UnprocessableEntityHttpException(sprintf(ValidationMessages::FILTER_POSITIVE_INTEGER, $name));
        }

        return (int) $value;
    }
}
