<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\ResolveDecisionEvaluationInput;
use App\Entity\DecisionEvaluation;
use App\Entity\Parameter;
use App\Exception\BusinessRuleViolationException;
use App\Service\RuleEvaluationService;
use App\Validation\RuleEvaluationMessages;
use App\Validation\ValidationMessages;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class ResolveDecisionEvaluationProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly RuleEvaluationService $ruleEvaluationService,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): DecisionEvaluation
    {
        if (!$data instanceof ResolveDecisionEvaluationInput || null === $data->parameterId) {
            throw new \InvalidArgumentException(RuleEvaluationMessages::PAYLOAD_INVALID);
        }

        $parameter = $this->entityManager->find(Parameter::class, $data->parameterId);
        if (!$parameter instanceof Parameter) {
            throw new UnprocessableEntityHttpException(ValidationMessages::PARAMETER_NOT_FOUND);
        }

        try {
            $match = $this->ruleEvaluationService->resolve($data->parameterId, $data->values);
        } catch (BusinessRuleViolationException $exception) {
            throw new UnprocessableEntityHttpException($exception->getMessage(), $exception);
        }

        $evaluation = (new DecisionEvaluation())
            ->setParameter($parameter)
            ->setInputValues($match->inputValues)
            ->setOutputValues($match->outputValues)
            ->setMatched($match->matched)
            ->setMatchedRule($match->rule)
            ->setMatchedOutcome($match->outcome)
            ->setMatchedAt(new \DateTimeImmutable())
            ->setMessage($match->message);

        $this->entityManager->persist($evaluation);
        $this->entityManager->flush();

        return $evaluation;
    }
}
