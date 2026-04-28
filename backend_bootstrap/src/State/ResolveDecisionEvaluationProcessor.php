<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\ResolveDecisionEvaluationInput;
use App\Entity\DecisionEvaluation;
use App\Service\RuleEvaluationService;
use Doctrine\ORM\EntityManagerInterface;

final class ResolveDecisionEvaluationProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly RuleEvaluationService $ruleEvaluationService,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): DecisionEvaluation
    {
        if (!$data instanceof ResolveDecisionEvaluationInput) {
            throw new \InvalidArgumentException('Payload de avaliacao invalido.');
        }

        $match = $this->ruleEvaluationService->resolve($data->values);

        $evaluation = (new DecisionEvaluation())
            ->setInputValues($match->inputValues)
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
