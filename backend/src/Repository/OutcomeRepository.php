<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Outcome;
use App\Entity\ResultField;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Outcome>
 */
final class OutcomeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Outcome::class);
    }

    public function usesResultField(ResultField $resultField): bool
    {
        $parameter = $resultField->getParameter();
        if (null === $parameter || null === $resultField->getId()) {
            return false;
        }

        foreach ($this->findBy(['parameter' => $parameter], ['id' => 'ASC']) as $outcome) {
            foreach ($outcome->getResultValues() as $resultValue) {
                if (!is_array($resultValue)) {
                    continue;
                }

                if ((int) ($resultValue['resultFieldId'] ?? 0) === (int) $resultField->getId()) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param array<int, int> $resultFieldIds
     */
    public function usesAnyResultFieldValue(array $resultFieldIds, string $value): bool
    {
        $resultFieldIds = array_values(array_unique(array_filter(array_map('intval', $resultFieldIds))));
        if ([] === $resultFieldIds) {
            return false;
        }

        foreach ($this->findBy([], ['id' => 'ASC']) as $outcome) {
            foreach ($outcome->getResultValues() as $resultValue) {
                if (!is_array($resultValue) || !in_array((int) ($resultValue['resultFieldId'] ?? 0), $resultFieldIds, true)) {
                    continue;
                }

                if ($this->valueContains($resultValue['value'] ?? null, $value)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function valueContains(mixed $actual, string $expected): bool
    {
        if (is_array($actual)) {
            foreach ($actual as $item) {
                if ($this->valueContains($item, $expected)) {
                    return true;
                }
            }

            return false;
        }

        return trim((string) $actual) === $expected;
    }
}
