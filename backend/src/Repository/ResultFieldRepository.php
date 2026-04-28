<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\DataSource;
use App\Entity\OptionList;
use App\Entity\Parameter;
use App\Entity\ResultField;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ResultField>
 */
class ResultFieldRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ResultField::class);
    }

    public function existsByIdForParameter(int $id, Parameter|int $parameter): bool
    {
        $parameterId = $parameter instanceof Parameter ? (int) $parameter->getId() : (int) $parameter;

        return $this->count(['id' => $id, 'parameter' => $parameterId]) > 0;
    }

    /**
     * @return array<int, ResultField>
     */
    public function findByParameter(Parameter|int $parameter): array
    {
        $parameterId = $parameter instanceof Parameter ? (int) $parameter->getId() : (int) $parameter;

        return $this->findBy(['parameter' => $parameterId], ['name' => 'ASC', 'id' => 'ASC']);
    }

    public function usesOptionList(OptionList $optionList): bool
    {
        return $this->count(['optionList' => $optionList]) > 0;
    }

    public function usesDataSource(DataSource $dataSource): bool
    {
        return $this->count(['dataSource' => $dataSource]) > 0;
    }
}
