<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Condition;
use App\Entity\DecisionRule;
use App\Exception\BusinessRuleViolationException;
use App\Entity\SynchronizationPending;
use App\Service\DecisionEngineIntegrityService;
use App\Service\DecisionRulePriorityService;
use App\Service\RuleLookupCacheInvalidator;
use App\Service\SynchronizationPendingService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class DecisionRulePersistProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly DecisionEngineIntegrityService $decisionEngineIntegrityService,
        private readonly DecisionRulePriorityService $decisionRulePriorityService,
        private readonly RuleLookupCacheInvalidator $ruleLookupCacheInvalidator,
        private readonly SynchronizationPendingService $synchronizationPendingService,
        private readonly EntityManagerInterface $entityManager,
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private readonly ProcessorInterface $persistProcessor,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        $isNew = $data instanceof DecisionRule && null === $data->getId();
        if ($data instanceof DecisionRule) {
            try {
                if (
                    $data->getPreviousRule() instanceof DecisionRule
                    && $data->getRuleVersion() <= $data->getPreviousRule()->getRuleVersion()
                ) {
                    $data->setRuleVersion($data->getPreviousRule()->getRuleVersion() + 1);
                }

                $this->decisionEngineIntegrityService->assertRuleCanBePersisted($data);
                $this->decisionRulePriorityService->applyCalculatedPriorities($data);
            } catch (BusinessRuleViolationException $exception) {
                throw new UnprocessableEntityHttpException($exception->getMessage(), $exception);
            }
        }

        $result = $this->persistProcessor->process($data, $operation, $uriVariables, $context);

        if ($data instanceof DecisionRule) {
            $this->ruleLookupCacheInvalidator->invalidateParameter($data->getParameter());
            if (null !== $data->getParameter()) {
                $this->synchronizationPendingService->createForParameterChange(
                    $data->getParameter(),
                    'decision_rule',
                    $isNew ? SynchronizationPending::OPERATION_CREATE : SynchronizationPending::OPERATION_UPDATE,
                    'decision_rule',
                    $data->getId(),
                    [
                        'name' => $data->getName(),
                        'description' => $data->getDescription(),
                        'ruleVersion' => $data->getRuleVersion(),
                        'previousRuleId' => $data->getPreviousRule()?->getId(),
                        'changeReason' => $data->getChangeReason(),
                        'structureVersionId' => $data->getStructureVersion()?->getId(),
                        'structureVersionNumber' => $data->getStructureVersion()?->getVersionNumber(),
                        'priority' => $data->getPriority(),
                        'calculatedPriority' => $data->getCalculatedPriority(),
                        'consideredPriority' => $data->getConsideredPriority(),
                        'specificConditionCount' => $data->getSpecificConditionCount(),
                        'active' => $data->isActive(),
                        'validFrom' => $data->getValidFrom()?->format(\DateTimeInterface::ATOM),
                        'validUntil' => $data->getValidUntil()?->format(\DateTimeInterface::ATOM),
                        'outcomeId' => $data->getOutcome()?->getId(),
                        'outcomeCode' => $data->getOutcome()?->getCode(),
                        'clauses' => $data->getClauses(),
                        'clausesByCode' => $this->buildClausesByCode($data),
                    ],
                    $data->getStructureVersion(),
                    $data,
                );
            }
        }

        return $result;
    }

    /**
     * @return array<int, array{conditionCode:string, operator:string, comparisonValue:mixed}>
     */
    private function buildClausesByCode(DecisionRule $rule): array
    {
        $clauses = [];
        foreach ($rule->getClauses() as $clause) {
            $condition = $this->entityManager->getRepository(Condition::class)->find($clause['conditionId'] ?? null);
            if (!$condition instanceof Condition) {
                continue;
            }

            $clauses[] = [
                'conditionCode' => $condition->getCode(),
                'operator' => $clause['operator'] ?? 'equals',
                'comparisonValue' => $clause['comparisonValue'] ?? null,
            ];
        }

        return $clauses;
    }
}
