<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Condition;
use App\Entity\DecisionRule;
use App\Entity\OptionList;
use App\Entity\OptionListItem;
use App\Entity\Outcome;
use App\Entity\Parameter;
use App\Enum\ConditionFieldType;
use App\Enum\FieldSourceType;
use App\Exception\BusinessRuleViolationException;
use App\Repository\ConditionRepository;
use App\Repository\DecisionRuleRepository;
use App\Repository\ParameterRepository;
use App\Repository\ResultFieldRepository;
use App\Service\RuleEvaluationService;
use PHPUnit\Framework\TestCase;

final class RuleEvaluationServiceTest extends TestCase
{
    public function testResolveMatchesRuleWhenParameterConditionReceivesValidReferencedRuleId(): void
    {
        $parameter = $this->createParameterWithId(10, 'Parametro destino');
        $referencedParameter = $this->createParameterWithId(11, 'Parametro origem');
        $condition = $this->createParameterConditionWithId(101, $parameter, $referencedParameter, 'Regra do parametro origem');
        $outcome = (new Outcome())
            ->setParameter($parameter)
            ->setCode('ALIQUOTA')
            ->setName('Aliquota MG')
            ->setResultValues([]);
        $rule = (new DecisionRule())
            ->setParameter($parameter)
            ->setName('Regra dependente')
            ->setOutcome($outcome)
            ->setValidFrom(new \DateTimeImmutable('-1 day'))
            ->setActive(true)
            ->setSpecificConditionCount(1)
            ->setClauses([
                [
                    'conditionId' => 101,
                    'operator' => 'equals',
                    'comparisonValue' => 501,
                ],
            ]);

        $parameterRepository = $this->createMock(ParameterRepository::class);
        $conditionRepository = $this->createMock(ConditionRepository::class);
        $resultFieldRepository = $this->createMock(ResultFieldRepository::class);
        $ruleRepository = $this->createMock(DecisionRuleRepository::class);

        $parameterRepository
            ->expects($this->once())
            ->method('find')
            ->with(10)
            ->willReturn($parameter);

        $conditionRepository
            ->expects($this->once())
            ->method('findByParameter')
            ->with($parameter)
            ->willReturn([$condition]);

        $resultFieldRepository
            ->expects($this->once())
            ->method('findByParameter')
            ->with($parameter)
            ->willReturn([]);

        $ruleRepository
            ->expects($this->once())
            ->method('findFirstMatchingActiveByParameterAt')
            ->with($parameter, $this->isInstanceOf(\DateTimeImmutable::class), $this->anything(), $this->anything())
            ->willReturn($rule);

        $ruleRepository
            ->expects($this->once())
            ->method('existsByIdForParameter')
            ->with(501, $referencedParameter)
            ->willReturn(true);

        $service = new RuleEvaluationService($parameterRepository, $conditionRepository, $resultFieldRepository, $ruleRepository);
        $match = $service->resolve(10, [
            [
                'conditionId' => 101,
                'value' => 501,
            ],
        ]);

        self::assertTrue($match->matched);
        self::assertSame($rule, $match->rule);
        self::assertSame($outcome, $match->outcome);
        self::assertSame(501, $match->inputValues[0]['value'] ?? null);
    }

    public function testResolveRejectsReferencedRuleIdThatDoesNotBelongToReferencedParameter(): void
    {
        $parameter = $this->createParameterWithId(20, 'Parametro destino');
        $referencedParameter = $this->createParameterWithId(21, 'Parametro origem');
        $condition = $this->createParameterConditionWithId(201, $parameter, $referencedParameter, 'Regra do parametro origem');

        $parameterRepository = $this->createMock(ParameterRepository::class);
        $conditionRepository = $this->createMock(ConditionRepository::class);
        $resultFieldRepository = $this->createMock(ResultFieldRepository::class);
        $ruleRepository = $this->createMock(DecisionRuleRepository::class);

        $parameterRepository
            ->expects($this->once())
            ->method('find')
            ->with(20)
            ->willReturn($parameter);

        $conditionRepository
            ->expects($this->once())
            ->method('findByParameter')
            ->with($parameter)
            ->willReturn([$condition]);

        $resultFieldRepository
            ->expects($this->once())
            ->method('findByParameter')
            ->with($parameter)
            ->willReturn([]);

        $ruleRepository
            ->expects($this->never())
            ->method('findFirstMatchingActiveByParameterAt')
            ->with($parameter, $this->isInstanceOf(\DateTimeImmutable::class), $this->anything(), $this->anything());

        $ruleRepository
            ->expects($this->once())
            ->method('existsByIdForParameter')
            ->with(999, $referencedParameter)
            ->willReturn(false);

        $service = new RuleEvaluationService($parameterRepository, $conditionRepository, $resultFieldRepository, $ruleRepository);

        $this->expectException(BusinessRuleViolationException::class);
        $this->expectExceptionMessage('O valor informado para a condicao "Regra do parametro origem" precisa referenciar uma regra valida do parametro "Parametro origem".');

        $service->resolve(20, [
            [
                'conditionId' => 201,
                'value' => 999,
            ],
        ]);
    }

    public function testResolveMatchesRuleWithoutConditionsWhenParameterHasDirectValuesOnly(): void
    {
        $parameter = $this->createParameterWithId(30, 'Parametro direto');
        $outcome = (new Outcome())
            ->setParameter($parameter)
            ->setCode('ALIQUOTA_DIRETA')
            ->setName('Aliquota direta')
            ->setResultValues([]);
        $rule = (new DecisionRule())
            ->setParameter($parameter)
            ->setName('Regra padrao')
            ->setOutcome($outcome)
            ->setValidFrom(new \DateTimeImmutable('-1 day'))
            ->setActive(true)
            ->setClauses([]);

        $parameterRepository = $this->createMock(ParameterRepository::class);
        $conditionRepository = $this->createMock(ConditionRepository::class);
        $resultFieldRepository = $this->createMock(ResultFieldRepository::class);
        $ruleRepository = $this->createMock(DecisionRuleRepository::class);

        $parameterRepository
            ->expects($this->once())
            ->method('find')
            ->with(30)
            ->willReturn($parameter);

        $conditionRepository
            ->expects($this->once())
            ->method('findByParameter')
            ->with($parameter)
            ->willReturn([]);

        $resultFieldRepository
            ->expects($this->once())
            ->method('findByParameter')
            ->with($parameter)
            ->willReturn([]);

        $ruleRepository
            ->expects($this->once())
            ->method('findFirstMatchingActiveByParameterAt')
            ->with($parameter, $this->isInstanceOf(\DateTimeImmutable::class), $this->anything(), $this->anything())
            ->willReturn($rule);

        $service = new RuleEvaluationService($parameterRepository, $conditionRepository, $resultFieldRepository, $ruleRepository);
        $match = $service->resolve(30, []);

        self::assertTrue($match->matched);
        self::assertSame($rule, $match->rule);
        self::assertSame($outcome, $match->outcome);
        self::assertSame([], $match->inputValues);
    }

    public function testResolveRejectsDependentOptionValueThatDoesNotBelongToParentConditionValue(): void
    {
        $parameter = $this->createParameterWithId(40, 'Parametro localidade');
        $stateCondition = (new Condition())
            ->setParameter($parameter)
            ->setCode('ESTADO')
            ->setName('Estado')
            ->setFieldType(ConditionFieldType::Text)
            ->setRequired(true);
        $this->setEntityId($stateCondition, 401);

        $cityList = (new OptionList())
            ->setCode('CIDADES')
            ->setName('Cidades');
        $cityList->addItem(
            (new OptionListItem())
                ->setCode('BELO_HORIZONTE')
                ->setLabel('Belo Horizonte')
                ->setValue('BH')
                ->setParentValue('MG')
                ->setActive(true)
        );

        $cityCondition = (new Condition())
            ->setParameter($parameter)
            ->setCode('CIDADE')
            ->setName('Cidade')
            ->setFieldType(ConditionFieldType::Option)
            ->setSourceType(FieldSourceType::List)
            ->setOptionList($cityList)
            ->setDependsOnCondition($stateCondition);
        $this->setEntityId($cityCondition, 402);

        $parameterRepository = $this->createMock(ParameterRepository::class);
        $conditionRepository = $this->createMock(ConditionRepository::class);
        $resultFieldRepository = $this->createMock(ResultFieldRepository::class);
        $ruleRepository = $this->createMock(DecisionRuleRepository::class);

        $parameterRepository
            ->expects($this->once())
            ->method('find')
            ->with(40)
            ->willReturn($parameter);

        $conditionRepository
            ->expects($this->once())
            ->method('findByParameter')
            ->with($parameter)
            ->willReturn([$stateCondition, $cityCondition]);

        $resultFieldRepository
            ->expects($this->once())
            ->method('findByParameter')
            ->with($parameter)
            ->willReturn([]);

        $ruleRepository
            ->expects($this->never())
            ->method('findFirstMatchingActiveByParameterAt');

        $service = new RuleEvaluationService($parameterRepository, $conditionRepository, $resultFieldRepository, $ruleRepository);

        $this->expectException(BusinessRuleViolationException::class);
        $this->expectExceptionMessage('O valor informado para a condicao "Cidade" nao pertence ao valor informado em "Estado".');

        $service->resolve(40, [
            ['conditionId' => 401, 'value' => 'SP'],
            ['conditionId' => 402, 'value' => 'BH'],
        ]);
    }

    private function createParameterWithId(int $id, string $name): Parameter
    {
        $parameter = (new Parameter())
            ->setCode('PARAM_' . $id)
            ->setName($name);

        $this->setEntityId($parameter, $id);

        return $parameter;
    }

    private function createParameterConditionWithId(int $id, Parameter $parameter, Parameter $referencedParameter, string $name): Condition
    {
        $condition = (new Condition())
            ->setParameter($parameter)
            ->setCode('COND_' . $id)
            ->setName($name)
            ->setFieldType(ConditionFieldType::Parameter)
            ->setReferencedParameter($referencedParameter)
            ->setRequired(true);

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
