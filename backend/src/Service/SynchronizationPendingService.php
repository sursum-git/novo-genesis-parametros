<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\DecisionRule;
use App\Entity\Parameter;
use App\Entity\ParameterStructureVersion;
use App\Entity\Subscriber;
use App\Entity\SynchronizationPending;
use App\Entity\SynchronizationPolicy;
use Doctrine\ORM\EntityManagerInterface;

final class SynchronizationPendingService
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function createForParameterChange(
        Parameter $parameter,
        string $targetTable,
        string $operation,
        string $sourceObjectType,
        ?int $sourceObjectId,
        array $payload = [],
        ?ParameterStructureVersion $structureVersion = null,
        ?DecisionRule $rule = null,
    ): void {
        if (null === $parameter->getId()) {
            return;
        }

        $now = new \DateTimeImmutable();
        $policies = $this->findCandidatePolicies($targetTable, $parameter, $now);
        if ([] === $policies) {
            return;
        }

        $subscribers = $this->entityManager->getRepository(Subscriber::class)->findBy(['active' => true]);
        if ([] === $subscribers) {
            return;
        }

        $created = false;
        foreach ($subscribers as $subscriber) {
            if (!$subscriber instanceof Subscriber) {
                continue;
            }

            $policy = $this->selectBestPolicyForSubscriber($policies, $subscriber);
            if (!$policy instanceof SynchronizationPolicy || !$this->shouldCreatePending($policy)) {
                continue;
            }

            $pending = (new SynchronizationPending())
                ->setSubscriber($subscriber)
                ->setPolicy($policy)
                ->setParameter($parameter)
                ->setStructureVersion($structureVersion)
                ->setRule($rule)
                ->setStatus($this->statusForPolicy($policy))
                ->setOperation($operation)
                ->setSourceObjectType($sourceObjectType)
                ->setSourceObjectId($sourceObjectId)
                ->setPayload(array_merge([
                    'targetTable' => $targetTable,
                    'operation' => $operation,
                    'sourceObjectType' => $sourceObjectType,
                    'sourceObjectId' => $sourceObjectId,
                    'parameterId' => $parameter->getId(),
                    'parameterCode' => $parameter->getCode(),
                    'parameterName' => $parameter->getName(),
                    'parameterType' => $parameter->getParameterType(),
                    'policyMode' => $policy->getMode(),
                    'createdAt' => $now->format(\DateTimeInterface::ATOM),
                ], $payload));

            $this->entityManager->persist($pending);
            $created = true;
        }

        if ($created) {
            $this->entityManager->flush();
        }
    }

    /**
     * @return array<int, SynchronizationPolicy>
     */
    private function findCandidatePolicies(string $targetTable, Parameter $parameter, \DateTimeImmutable $now): array
    {
        $policies = $this->entityManager->createQueryBuilder()
            ->select('policy', 'subscriber', 'parameter', 'parameterGroup')
            ->from(SynchronizationPolicy::class, 'policy')
            ->leftJoin('policy.subscriber', 'subscriber')
            ->leftJoin('policy.parameter', 'parameter')
            ->leftJoin('policy.parameterGroup', 'parameterGroup')
            ->andWhere('policy.active = true')
            ->andWhere('policy.targetTable = :targetTable')
            ->andWhere('policy.validFrom <= :now')
            ->andWhere('policy.validUntil IS NULL OR policy.validUntil >= :now')
            ->setParameter('targetTable', $targetTable)
            ->setParameter('now', $now)
            ->getQuery()
            ->getResult();

        return array_values(array_filter(
            $policies,
            fn (SynchronizationPolicy $policy): bool => $this->policyMatchesParameter($policy, $parameter)
        ));
    }

    private function policyMatchesParameter(SynchronizationPolicy $policy, Parameter $parameter): bool
    {
        if ($policy->getParameter() instanceof Parameter && $policy->getParameter()->getId() !== $parameter->getId()) {
            return false;
        }

        if (
            null !== $policy->getParameterGroup()
            && $policy->getParameterGroup()->getId() !== $parameter->getParameterGroup()?->getId()
        ) {
            return false;
        }

        if (null !== $policy->getParameterType() && $policy->getParameterType() !== $parameter->getParameterType()) {
            return false;
        }

        return true;
    }

    /**
     * @param array<int, SynchronizationPolicy> $policies
     */
    private function selectBestPolicyForSubscriber(array $policies, Subscriber $subscriber): ?SynchronizationPolicy
    {
        $bestPolicy = null;
        $bestRank = -1;

        foreach ($policies as $policy) {
            $policySubscriber = $policy->getSubscriber();
            if ($policySubscriber instanceof Subscriber && $policySubscriber->getId() !== $subscriber->getId()) {
                continue;
            }

            $rank = $this->policyRank($policy);
            if ($rank > $bestRank) {
                $bestPolicy = $policy;
                $bestRank = $rank;
            }
        }

        return $bestPolicy;
    }

    private function policyRank(SynchronizationPolicy $policy): int
    {
        $rank = $policy->getSubscriber() instanceof Subscriber ? 100 : 0;
        $rank += $policy->getParameter() instanceof Parameter ? 40 : 0;
        $rank += null !== $policy->getParameterGroup() ? 20 : 0;
        $rank += null !== $policy->getParameterType() ? 10 : 0;

        return $rank;
    }

    private function shouldCreatePending(SynchronizationPolicy $policy): bool
    {
        return !in_array($policy->getMode(), [
            SynchronizationPolicy::MODE_DISABLED,
            SynchronizationPolicy::MODE_INDEPENDENT,
        ], true);
    }

    private function statusForPolicy(SynchronizationPolicy $policy): string
    {
        if (
            $policy->isRequiresAcceptance()
            || in_array($policy->getMode(), [SynchronizationPolicy::MODE_ACCEPTANCE, SynchronizationPolicy::MODE_OPTIONAL], true)
        ) {
            return SynchronizationPending::STATUS_AWAITING_ACCEPTANCE;
        }

        return SynchronizationPending::STATUS_PENDING;
    }
}
