<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Parameter;
use App\Entity\ParameterGroup;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Parameter>
 */
class ParameterRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Parameter::class);
    }

    public function usesParameterGroup(ParameterGroup $parameterGroup): bool
    {
        return (int) $this->createQueryBuilder('parameter')
            ->select('COUNT(parameter.id)')
            ->andWhere('parameter.parameterGroup = :parameterGroup')
            ->setParameter('parameterGroup', $parameterGroup)
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }

    /**
     * @return array<int, Parameter>
     */
    public function findCollectionPage(int $offset, int $limit, bool $includeDeactivated): array
    {
        $queryBuilder = $this->createOrderedQueryBuilder();
        if (!$includeDeactivated) {
            $queryBuilder
                ->andWhere('parameter.deactivationDate IS NULL OR parameter.deactivationDate > :today')
                ->setParameter('today', new \DateTimeImmutable('today'));
        }

        return $queryBuilder
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countCollection(bool $includeDeactivated): int
    {
        $queryBuilder = $this->createQueryBuilder('parameter')
            ->select('COUNT(parameter.id)');

        if (!$includeDeactivated) {
            $queryBuilder
                ->andWhere('parameter.deactivationDate IS NULL OR parameter.deactivationDate > :today')
                ->setParameter('today', new \DateTimeImmutable('today'));
        }

        return (int) $queryBuilder
            ->getQuery()
            ->getSingleScalarResult();
    }

    private function createOrderedQueryBuilder()
    {
        return $this->createQueryBuilder('parameter')
            ->leftJoin('parameter.parameterGroup', 'parameterGroup')
            ->addSelect('parameterGroup')
            ->orderBy('parameter.name', 'ASC')
            ->addOrderBy('parameter.code', 'ASC')
            ->addOrderBy('parameter.id', 'ASC');
    }
}
