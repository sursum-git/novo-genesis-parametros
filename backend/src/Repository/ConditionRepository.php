<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Condition;
use App\Entity\DataSource;
use App\Entity\OptionList;
use App\Entity\Parameter;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Condition>
 */
class ConditionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Condition::class);
    }

    public function existsByIdForParameter(int $id, Parameter|int $parameter): bool
    {
        $parameterId = $parameter instanceof Parameter ? (int) $parameter->getId() : (int) $parameter;

        return $this->count(['id' => $id, 'parameter' => $parameterId]) > 0;
    }

    /**
     * @return array<int, Condition>
     */
    public function findByParameter(Parameter|int $parameter): array
    {
        $parameterId = $parameter instanceof Parameter ? (int) $parameter->getId() : (int) $parameter;

        return $this->findBy(['parameter' => $parameterId], ['name' => 'ASC', 'id' => 'ASC']);
    }

    public function findOneByIdForParameter(int $id, Parameter|int $parameter): ?Condition
    {
        $parameterId = $parameter instanceof Parameter ? (int) $parameter->getId() : (int) $parameter;

        return $this->findOneBy(['id' => $id, 'parameter' => $parameterId]);
    }

    public function usesOptionList(OptionList $optionList): bool
    {
        return $this->count(['optionList' => $optionList]) > 0;
    }

    public function usesDataSource(DataSource $dataSource): bool
    {
        return $this->count(['dataSource' => $dataSource]) > 0;
    }

    /**
     * @return array<int, Condition>
     */
    public function findCollectionPage(?Parameter $parameter, int $offset, int $limit): array
    {
        $queryBuilder = $this->createOrderedQueryBuilder();
        if ($parameter instanceof Parameter) {
            $queryBuilder
                ->andWhere('condition.parameter = :parameter')
                ->setParameter('parameter', $parameter);
        }

        return $queryBuilder
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countCollection(?Parameter $parameter): int
    {
        $queryBuilder = $this->createQueryBuilder('condition')
            ->select('COUNT(condition.id)');

        if ($parameter instanceof Parameter) {
            $queryBuilder
                ->andWhere('condition.parameter = :parameter')
                ->setParameter('parameter', $parameter);
        }

        return (int) $queryBuilder
            ->getQuery()
            ->getSingleScalarResult();
    }

    private function createOrderedQueryBuilder()
    {
        return $this->createQueryBuilder('condition')
            ->orderBy('condition.name', 'ASC')
            ->addOrderBy('condition.code', 'ASC')
            ->addOrderBy('condition.id', 'ASC');
    }
}
