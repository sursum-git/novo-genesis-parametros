<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Entity\RuleLookupAuditLog;
use App\Validation\ValidationMessages;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class RuleLookupAuditLogCollectionProvider implements ProviderInterface
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $request = $context['request'] ?? null;
        if (!$request instanceof Request) {
            return [];
        }

        $parameterId = $this->readPositiveInt($request, 'parameterId');
        $ruleId = $this->readPositiveInt($request, 'ruleId');
        $limit = $this->readPositiveInt($request, 'limit') ?? 20;
        $limit = min($limit, 100);

        $builder = $this->entityManager->createQueryBuilder()
            ->select('log')
            ->from(RuleLookupAuditLog::class, 'log')
            ->orderBy('log.createdAt', 'DESC')
            ->addOrderBy('log.id', 'DESC')
            ->setMaxResults($limit);

        if (null !== $parameterId) {
            $builder->andWhere('log.parameterId = :parameterId')->setParameter('parameterId', $parameterId);
        }

        if (null !== $ruleId) {
            $builder->andWhere('log.ruleId = :ruleId')->setParameter('ruleId', $ruleId);
        }

        return $builder->getQuery()->getResult();
    }

    private function readPositiveInt(Request $request, string $name): ?int
    {
        $rawValue = $request->query->get($name);
        if (null === $rawValue || '' === $rawValue) {
            return null;
        }

        $value = filter_var($rawValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (false === $value) {
            throw new UnprocessableEntityHttpException(sprintf(ValidationMessages::FILTER_POSITIVE_INTEGER, $name));
        }

        return (int) $value;
    }
}
