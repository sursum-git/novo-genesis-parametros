<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Condition;
use App\Entity\Outcome;
use App\Entity\Parameter;
use App\Entity\ResultField;
use App\Entity\ValueValidationRule;
use App\Enum\ConditionFieldType;
use App\Exception\BusinessRuleViolationException;
use App\Repository\ValueValidationRuleRepository;
use App\Service\CrossFieldValidationService;
use PHPUnit\Framework\TestCase;

final class CrossFieldValidationServiceTest extends TestCase
{
    public function testValidateRejectsConditionValueWhenCriteriaMatchAndValueIsNotAllowed(): void
    {
        $parameter = $this->createParameterWithId(1);
        $conditionA = $this->createConditionWithId(10, $parameter, 'Condicao A', ConditionFieldType::Text);
        $conditionB = $this->createConditionWithId(11, $parameter, 'Condicao B', ConditionFieldType::Text);
        $conditionC = $this->createConditionWithId(12, $parameter, 'Condicao C', ConditionFieldType::Text);

        $validationRule = (new ValueValidationRule())
            ->setParameter($parameter)
            ->setCode('VALIDA_C')
            ->setName('Valida C')
            ->setTargetType(ValueValidationRule::TARGET_CONDITION)
            ->setTargetCondition($conditionC)
            ->setCriteria([
                ['sourceType' => 'condition', 'sourceId' => 10, 'operator' => 'equals', 'value' => 'x'],
                ['sourceType' => 'condition', 'sourceId' => 11, 'operator' => 'equals', 'value' => 'y'],
            ])
            ->setAllowedValues(['r', 't', 'w']);

        $repository = $this->createMock(ValueValidationRuleRepository::class);
        $repository
            ->expects($this->once())
            ->method('findActiveByParameter')
            ->with($parameter)
            ->willReturn([$validationRule]);

        $service = new CrossFieldValidationService($repository);

        $this->expectException(BusinessRuleViolationException::class);
        $this->expectExceptionMessage('O valor informado para "Condicao C" nao e permitido pela validacao "Valida C".');

        $service->validate(
            $parameter,
            [10 => $conditionA, 11 => $conditionB, 12 => $conditionC],
            [],
            [
                10 => ['value' => 'x'],
                11 => ['value' => 'y'],
                12 => ['value' => 'z'],
            ],
            []
        );
    }

    public function testValidateRejectsResultValueBasedOnConditionCriteria(): void
    {
        $parameter = $this->createParameterWithId(2);
        $stateCondition = $this->createConditionWithId(20, $parameter, 'Estado', ConditionFieldType::Text);
        $taxResultField = $this->createResultFieldWithId(30, $parameter, 'Aliquota', ConditionFieldType::Number);

        $validationRule = (new ValueValidationRule())
            ->setParameter($parameter)
            ->setCode('VALIDA_ALIQUOTA')
            ->setName('Valida aliquota')
            ->setTargetType(ValueValidationRule::TARGET_RESULT)
            ->setTargetResultField($taxResultField)
            ->setCriteria([
                ['sourceType' => 'condition', 'sourceId' => 20, 'operator' => 'equals', 'value' => 'MG'],
            ])
            ->setAllowedValues([12, 18]);

        $repository = $this->createMock(ValueValidationRuleRepository::class);
        $repository
            ->expects($this->once())
            ->method('findActiveByParameter')
            ->with($parameter)
            ->willReturn([$validationRule]);

        $service = new CrossFieldValidationService($repository);

        $this->expectException(BusinessRuleViolationException::class);
        $this->expectExceptionMessage('O valor informado para "Aliquota" nao e permitido pela validacao "Valida aliquota".');

        $service->validate(
            $parameter,
            [20 => $stateCondition],
            [30 => $taxResultField],
            [20 => ['value' => 'MG']],
            [30 => ['value' => 17.0]]
        );
    }

    private function createParameterWithId(int $id): Parameter
    {
        $parameter = (new Parameter())
            ->setCode('PARAM_' . $id)
            ->setName('Parametro ' . $id);
        $this->setEntityId($parameter, $id);

        return $parameter;
    }

    private function createConditionWithId(int $id, Parameter $parameter, string $name, ConditionFieldType $fieldType): Condition
    {
        $condition = (new Condition())
            ->setParameter($parameter)
            ->setCode('COND_' . $id)
            ->setName($name)
            ->setFieldType($fieldType);
        $this->setEntityId($condition, $id);

        return $condition;
    }

    private function createResultFieldWithId(int $id, Parameter $parameter, string $name, ConditionFieldType $fieldType): ResultField
    {
        $resultField = (new ResultField())
            ->setParameter($parameter)
            ->setCode('RESULT_' . $id)
            ->setName($name)
            ->setFieldType($fieldType);
        $this->setEntityId($resultField, $id);

        return $resultField;
    }

    private function setEntityId(object $entity, int $id): void
    {
        $reflection = new \ReflectionObject($entity);
        $property = $reflection->getProperty('id');
        $property->setValue($entity, $id);
    }
}
