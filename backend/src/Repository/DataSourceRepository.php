<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ApiRepository;
use App\Entity\DataSource;
use App\Entity\DatabaseRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DataSource>
 */
class DataSourceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DataSource::class);
    }

    public function usesDatabaseRepository(DatabaseRepository $repository): bool
    {
        return $this->count(['databaseRepository' => $repository]) > 0;
    }

    public function usesApiRepository(ApiRepository $repository): bool
    {
        return $this->count(['apiRepository' => $repository]) > 0;
    }
}
