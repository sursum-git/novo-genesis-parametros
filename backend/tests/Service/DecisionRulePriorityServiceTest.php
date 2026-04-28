<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Condition;
use App\Entity\DecisionRule;
use App\Entity\Parameter;
use App\Repository\ConditionRepository;
use App\Service\DecisionRulePriorityService;
use PHPUnit\Framework\TestCase;

final class DecisionRulePriorityServiceTest extends TestCase
{
    public function testApplyCalculatedPrioritiesSumsDistinctConditionWeightsAndFallsBackWhenManualPriorityIsMissing(): void
    {
        $parameter = $this->createParameterWithId(11);
        $conditionA = $this->createConditionWithId(101, $parameter, 'Idade', 15);
        $conditionB = $this->createConditionWithId(102, $parameter, 'Perfil', 30);
        $rule = (new DecisionRule())
            ->setParameter($parameter)
            ->setPriority(null)
            ->setClauses([
                ['conditionId' => 101, 'operator' => 'greater_or_equal', 'comparisonValue' => '18'],
                ['conditionId' => 102, 'operator' => 'equals', 'comparisonValue' => 'premium'],
                ['conditionId' => 101, 'operator' => 'less_or_equal', 'comparisonValue' => '65'],
            ]);

        $conditionRepository = $this->createMock(ConditionRepository::class);
        $conditionRepository
            ->expects($this->once())
            ->method('findByParameter')
            ->with($parameter)
            ->willReturn([$conditionA, $conditionB]);

        $service = new DecisionRulePriorityService($conditionRepository);
        $service->applyCalculatedPriorities($rule);

        self::assertSame(45, $rule->getCalculatedPriority());
        self::assertSame(45, $rule->getConsideredPriority());
        self::assertSame(2, $rule->getSpecificConditionCount());
    }

    public function testApplyCalculatedPrioritiesKeepsManualPriorityAsConsideredPriority(): void
    {
        $parameter = $this->createParameterWithId(12);
        $condition = $this->createConditionWithId(201, $parameter, 'Tipo', 25);
        $rule = (new DecisionRule())
            ->setParameter($parameter)
            ->setPriority(120)
            ->setClauses([
                ['conditionId' => 201, 'operator' => 'equals', 'comparisonValue' => 'A'],
            ]);

        $conditionRepository = $this->createMock(ConditionRepository::class);
        $conditionRepository
            ->expects($this->once())
            ->method('findByParameter')
            ->with($parameter)
            ->willReturn([$condition]);

        $service = new DecisionRulePriorityService($conditionRepository);
        $service->applyCalculatedPriorities($rule);

        self::assertSame(25, $rule->getCalculatedPriority());
        self::assertSame(120, $rule->getConsideredPriority());
        self::assertSame(1, $rule->getSpecificConditionCount());
    }

    private function createParameterWithId(int $id): Parameter
    {
        $parameter = (new Parameter())
            ->setCode('PARAM_' . $id)
            ->setName('Parametro ' . $id);

        $this->setEntityId($parameter, $id);

        return $parameter;
    }

    private function createConditionWithId(int $id, Parameter $parameter, string $name, int $weight): Condition
    {
        $condition = (new Condition())
            ->setParameter($parameter)
            ->setCode('COND_' . $id)
            ->setName($name)
            ->setWeight($weight);

        $this->setEntityId($condition, $id);

        return $condition;
    }

    private function setEntityId(object $entity, int $id): void
    {
        $reflection = new \ReflectionObject($entity);
        $property = $reflection->getProperty('id');
        $property->setValue($entity, $id);
    }
}
