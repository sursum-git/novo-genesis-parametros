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
}
