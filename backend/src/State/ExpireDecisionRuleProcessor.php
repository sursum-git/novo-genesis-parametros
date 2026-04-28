<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\ExpireDecisionRuleInput;
use App\Entity\DecisionRule;
use App\Exception\BusinessRuleViolationException;
use App\Service\DecisionEngineIntegrityService;
use App\Service\RuleLookupCacheInvalidator;
use App\Validation\DecisionRuleMessages;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class ExpireDecisionRuleProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly DecisionEngineIntegrityService $decisionEngineIntegrityService,
        private readonly RuleLookupCacheInvalidator $ruleLookupCacheInvalidator,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): DecisionRule
    {
        $ruleId = isset($uriVariables['id']) ? (int) $uriVariables['id'] : 0;
        $rule = $this->entityManager->find(DecisionRule::class, $ruleId);
        if (!$rule instanceof DecisionRule) {
            throw new NotFoundHttpException(DecisionRuleMessages::NOT_FOUND);
        }

        $payload = $data instanceof ExpireDecisionRuleInput ? $data : new ExpireDecisionRuleInput();

        try {
            $validUntil = new \DateTimeImmutable((string) $payload->validUntil);
        } catch (\Throwable $exception) {
            throw new UnprocessableEntityHttpException(DecisionRuleMessages::EXPIRE_INVALID_DATE, $exception);
        }

        try {
            $this->decisionEngineIntegrityService->assertRuleCanBeExpired($rule, $validUntil);
        } catch (BusinessRuleViolationException $exception) {
            throw new UnprocessableEntityHttpException($exception->getMessage(), $exception);
        }

        $rule->setValidUntil($validUntil);
        $this->entityManager->flush();
        $this->ruleLookupCacheInvalidator->invalidateParameter($rule->getParameter());

        return $rule;
    }
}
