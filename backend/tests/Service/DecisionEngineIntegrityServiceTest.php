<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\ApiRepository;
use App\Entity\Condition;
use App\Entity\DataSource;
use App\Entity\DatabaseRepository;
use App\Entity\DecisionRule;
use App\Entity\Outcome;
use App\Entity\OptionList;
use App\Entity\OptionListItem;
use App\Entity\Parameter;
use App\Entity\ParameterGroup;
use App\Entity\ResultField;
use App\Exception\BusinessRuleViolationException;
use App\Repository\ConditionRepository;
use App\Repository\DataSourceRepository;
use App\Repository\DecisionEvaluationRepository;
use App\Repository\DecisionRuleRepository;
use App\Repository\ParameterRepository;
use App\Repository\ResultFieldRepository;
use App\Service\DecisionEngineIntegrityService;
use PHPUnit\Framework\TestCase;

final class DecisionEngineIntegrityServiceTest extends TestCase
{
    public function testAssertRuleCanBePersistedRejectsUnknownConditionInParameter(): void
    {
        $parameter = $this->createParameterWithId(10);
        $outcome = (new Outcome())->setParameter($parameter);
        $rule = (new DecisionRule())
            ->setParameter($parameter)
            ->setOutcome($outcome)
            ->setValidFrom('2026-01-01T08:00:00+00:00')
            ->setClauses([['conditionId' => 999, 'operator' => 'equals', 'comparisonValue' => 'x']]);

        $conditionRepository = $this->createMock(ConditionRepository::class);
        $resultFieldRepository = $this->createMock(ResultFieldRepository::class);
        $dataSourceRepository = $this->createMock(DataSourceRepository::class);
        $ruleRepository = $this->createMock(DecisionRuleRepository::class);
        $evaluationRepository = $this->createMock(DecisionEvaluationRepository::class);

        $conditionRepository
            ->expects($this->once())
            ->method('findOneByIdForParameter')
            ->with(999, $parameter)
            ->willReturn(null);

        $service = new DecisionEngineIntegrityService($conditionRepository, $resultFieldRepository, $dataSourceRepository, $ruleRepository, $evaluationRepository);

        $this->expectException(BusinessRuleViolationException::class);
        $this->expectExceptionMessage('A clausula 1 referencia uma condicao inexistente no parametro selecionado.');

        $service->assertRuleCanBePersisted($rule);
    }

    public function testAssertRuleCanBePersistedRejectsReferencedRuleOutsideReferencedParameter(): void
    {
        $parameter = $this->createParameterWithId(11);
        $referencedParameter = $this->createParameterWithId(12);
        $condition = (new Condition())
            ->setParameter($parameter)
            ->setCode('REGRA_ORIGEM')
            ->setName('Regra de origem')
            ->setFieldType(\App\Enum\ConditionFieldType::Parameter)
            ->setReferencedParameter($referencedParameter);
        $this->setEntityId($condition, 51);

        $outcome = (new Outcome())->setParameter($parameter);
        $rule = (new DecisionRule())
            ->setParameter($parameter)
            ->setOutcome($outcome)
            ->setValidFrom('2026-01-01T08:00:00+00:00')
            ->setClauses([['conditionId' => 51, 'operator' => 'equals', 'comparisonValue' => 999]]);

        $conditionRepository = $this->createMock(ConditionRepository::class);
        $resultFieldRepository = $this->createMock(ResultFieldRepository::class);
        $dataSourceRepository = $this->createMock(DataSourceRepository::class);
        $ruleRepository = $this->createMock(DecisionRuleRepository::class);
        $evaluationRepository = $this->createMock(DecisionEvaluationRepository::class);

        $conditionRepository
            ->expects($this->once())
            ->method('findOneByIdForParameter')
            ->with(51, $parameter)
            ->willReturn($condition);

        $ruleRepository
            ->expects($this->once())
            ->method('existsByIdForParameter')
            ->with(999, $referencedParameter)
            ->willReturn(false);

        $service = new DecisionEngineIntegrityService($conditionRepository, $resultFieldRepository, $dataSourceRepository, $ruleRepository, $evaluationRepository);

        $this->expectException(BusinessRuleViolationException::class);
        $this->expectExceptionMessage('A clausula 1 precisa apontar uma regra valida do parametro referenciado na condicao "Regra de origem".');

        $service->assertRuleCanBePersisted($rule);
    }

    public function testAssertOutcomeCanBePersistedRejectsMissingRequiredResultField(): void
    {
        $parameter = $this->createParameterWithId(20);
        $resultField = (new ResultField())
            ->setParameter($parameter)
            ->setCode('ALIQUOTA')
            ->setName('Aliquota')
            ->setRequired(true);
        $this->setEntityId($resultField, 7);

        $outcome = (new Outcome())
            ->setParameter($parameter)
            ->setResultValues([]);

        $conditionRepository = $this->createMock(ConditionRepository::class);
        $resultFieldRepository = $this->createMock(ResultFieldRepository::class);
        $dataSourceRepository = $this->createMock(DataSourceRepository::class);
        $ruleRepository = $this->createMock(DecisionRuleRepository::class);
        $evaluationRepository = $this->createMock(DecisionEvaluationRepository::class);

        $resultFieldRepository
            ->expects($this->never())
            ->method('existsByIdForParameter');

        $service = new DecisionEngineIntegrityService($conditionRepository, $resultFieldRepository, $dataSourceRepository, $ruleRepository, $evaluationRepository);

        $this->expectException(BusinessRuleViolationException::class);
        $this->expectExceptionMessage('Cadastre ao menos um campo de resultado na combinacao.');

        $service->assertOutcomeCanBePersisted($outcome);
    }

    public function testAssertOutcomeCanBePersistedRejectsArrayForSingleValueResultField(): void
    {
        $parameter = $this->createParameterWithId(21);
        $resultField = (new ResultField())
            ->setParameter($parameter)
            ->setCode('ALIQUOTA')
            ->setName('Aliquota')
            ->setRequired(true)
            ->setMultipleValues(false);
        $this->setEntityId($resultField, 8);

        $outcome = (new Outcome())
            ->setParameter($parameter)
            ->setResultValues([
                [
                    'resultFieldId' => 8,
                    'value' => ['10', '20'],
                ],
            ]);

        $conditionRepository = $this->createMock(ConditionRepository::class);
        $resultFieldRepository = $this->createMock(ResultFieldRepository::class);
        $dataSourceRepository = $this->createMock(DataSourceRepository::class);
        $ruleRepository = $this->createMock(DecisionRuleRepository::class);
        $evaluationRepository = $this->createMock(DecisionEvaluationRepository::class);

        $resultFieldRepository
            ->expects($this->once())
            ->method('findByParameter')
            ->with($parameter)
            ->willReturn([$resultField]);

        $resultFieldRepository
            ->expects($this->once())
            ->method('existsByIdForParameter')
            ->with(8, $parameter)
            ->willReturn(true);

        $service = new DecisionEngineIntegrityService($conditionRepository, $resultFieldRepository, $dataSourceRepository, $ruleRepository, $evaluationRepository);

        $this->expectException(BusinessRuleViolationException::class);
        $this->expectExceptionMessage('O campo de resultado "Aliquota" nao aceita multiplos valores.');

        $service->assertOutcomeCanBePersisted($outcome);
    }

    public function testAssertRuleCanBePersistedRejectsMissingInitialValidity(): void
    {
        $parameter = $this->createParameterWithId(12);
        $outcome = (new Outcome())->setParameter($parameter);
        $rule = (new DecisionRule())
            ->setParameter($parameter)
            ->setOutcome($outcome)
            ->setClauses([['conditionId' => 10, 'operator' => 'equals', 'comparisonValue' => 'x']]);

        $conditionRepository = $this->createMock(ConditionRepository::class);
        $resultFieldRepository = $this->createMock(ResultFieldRepository::class);
        $dataSourceRepository = $this->createMock(DataSourceRepository::class);
        $ruleRepository = $this->createMock(DecisionRuleRepository::class);
        $evaluationRepository = $this->createMock(DecisionEvaluationRepository::class);

        $conditionRepository->expects($this->never())->method('existsByIdForParameter');

        $service = new DecisionEngineIntegrityService($conditionRepository, $resultFieldRepository, $dataSourceRepository, $ruleRepository, $evaluationRepository);

        $this->expectException(BusinessRuleViolationException::class);
        $this->expectExceptionMessage('Informe a data e hora de vigencia inicial da regra.');

        $service->assertRuleCanBePersisted($rule);
    }

    public function testAssertRuleCanBePersistedRejectsFinalValidityBeforeInitialValidity(): void
    {
        $parameter = $this->createParameterWithId(13);
        $outcome = (new Outcome())->setParameter($parameter);
        $rule = (new DecisionRule())
            ->setParameter($parameter)
            ->setOutcome($outcome)
            ->setValidFrom('2026-05-10T12:00:00+00:00')
            ->setValidUntil('2026-05-10T11:59:00+00:00')
            ->setClauses([['conditionId' => 10, 'operator' => 'equals', 'comparisonValue' => 'x']]);

        $conditionRepository = $this->createMock(ConditionRepository::class);
        $resultFieldRepository = $this->createMock(ResultFieldRepository::class);
        $dataSourceRepository = $this->createMock(DataSourceRepository::class);
        $ruleRepository = $this->createMock(DecisionRuleRepository::class);
        $evaluationRepository = $this->createMock(DecisionEvaluationRepository::class);

        $conditionRepository->expects($this->never())->method('existsByIdForParameter');

        $service = new DecisionEngineIntegrityService($conditionRepository, $resultFieldRepository, $dataSourceRepository, $ruleRepository, $evaluationRepository);

        $this->expectException(BusinessRuleViolationException::class);
        $this->expectExceptionMessage('A data e hora de vigencia final nao pode ser menor que a vigencia inicial.');

        $service->assertRuleCanBePersisted($rule);
    }

    public function testAssertConditionCanBeDeletedRejectsRuleUsage(): void
    {
        $condition = new Condition();
        $conditionRepository = $this->createMock(ConditionRepository::class);
        $resultFieldRepository = $this->createMock(ResultFieldRepository::class);
        $dataSourceRepository = $this->createMock(DataSourceRepository::class);
        $ruleRepository = $this->createMock(DecisionRuleRepository::class);
        $evaluationRepository = $this->createMock(DecisionEvaluationRepository::class);

        $ruleRepository
            ->expects($this->once())
            ->method('usesCondition')
            ->with($condition)
            ->willReturn(true);

        $service = new DecisionEngineIntegrityService($conditionRepository, $resultFieldRepository, $dataSourceRepository, $ruleRepository, $evaluationRepository);

        $this->expectException(BusinessRuleViolationException::class);
        $this->expectExceptionMessage('Nao e possivel excluir uma condicao que ja esta em uso em regras.');

        $service->assertConditionCanBeDeleted($condition);
    }

    public function testAssertOutcomeCanBeDeletedRejectsRuleUsage(): void
    {
        $outcome = new Outcome();
        $conditionRepository = $this->createMock(ConditionRepository::class);
        $resultFieldRepository = $this->createMock(ResultFieldRepository::class);
        $dataSourceRepository = $this->createMock(DataSourceRepository::class);
        $ruleRepository = $this->createMock(DecisionRuleRepository::class);
        $evaluationRepository = $this->createMock(DecisionEvaluationRepository::class);

        $ruleRepository
            ->expects($this->once())
            ->method('usesOutcome')
            ->with($outcome)
            ->willReturn(true);

        $evaluationRepository->expects($this->never())->method('usesOutcome');

        $service = new DecisionEngineIntegrityService($conditionRepository, $resultFieldRepository, $dataSourceRepository, $ruleRepository, $evaluationRepository);

        $this->expectException(BusinessRuleViolationException::class);
        $this->expectExceptionMessage('Nao e possivel excluir uma combinacao de resultados associada a regras.');

        $service->assertOutcomeCanBeDeleted($outcome);
    }

    public function testAssertOutcomeCanBeDeletedRejectsEvaluationHistoryUsage(): void
    {
        $outcome = new Outcome();
        $conditionRepository = $this->createMock(ConditionRepository::class);
        $resultFieldRepository = $this->createMock(ResultFieldRepository::class);
        $dataSourceRepository = $this->createMock(DataSourceRepository::class);
        $ruleRepository = $this->createMock(DecisionRuleRepository::class);
        $evaluationRepository = $this->createMock(DecisionEvaluationRepository::class);

        $ruleRepository
            ->expects($this->once())
            ->method('usesOutcome')
            ->with($outcome)
            ->willReturn(false);

        $evaluationRepository
            ->expects($this->once())
            ->method('usesOutcome')
            ->with($outcome)
            ->willReturn(true);

        $service = new DecisionEngineIntegrityService($conditionRepository, $resultFieldRepository, $dataSourceRepository, $ruleRepository, $evaluationRepository);

        $this->expectException(BusinessRuleViolationException::class);
        $this->expectExceptionMessage('Nao e possivel excluir uma combinacao de resultados associada ao historico de avaliacoes.');

        $service->assertOutcomeCanBeDeleted($outcome);
    }

    public function testAssertOptionListCanBeDeletedRejectsConditionUsage(): void
    {
        $optionList = new OptionList();
        $conditionRepository = $this->createMock(ConditionRepository::class);
        $resultFieldRepository = $this->createMock(ResultFieldRepository::class);
        $dataSourceRepository = $this->createMock(DataSourceRepository::class);
        $ruleRepository = $this->createMock(DecisionRuleRepository::class);
        $evaluationRepository = $this->createMock(DecisionEvaluationRepository::class);

        $conditionRepository
            ->expects($this->once())
            ->method('usesOptionList')
            ->with($optionList)
            ->willReturn(true);

        $resultFieldRepository->expects($this->never())->method('usesOptionList');

        $service = new DecisionEngineIntegrityService($conditionRepository, $resultFieldRepository, $dataSourceRepository, $ruleRepository, $evaluationRepository);

        $this->expectException(BusinessRuleViolationException::class);
        $this->expectExceptionMessage('Nao e possivel excluir uma lista reutilizavel associada a condicoes.');

        $service->assertOptionListCanBeDeleted($optionList);
    }

    public function testAssertOptionListItemCanBeDeletedRejectsRuleUsage(): void
    {
        $optionList = new OptionList();
        $optionListItem = (new OptionListItem())
            ->setOptionList($optionList)
            ->setValue('MG');
        $condition = (new Condition())->setOptionList($optionList);

        $conditionRepository = $this->createMock(ConditionRepository::class);
        $resultFieldRepository = $this->createMock(ResultFieldRepository::class);
        $dataSourceRepository = $this->createMock(DataSourceRepository::class);
        $ruleRepository = $this->createMock(DecisionRuleRepository::class);
        $evaluationRepository = $this->createMock(DecisionEvaluationRepository::class);
        $conditionRepository
            ->expects($this->once())
            ->method('findBy')
            ->with(['optionList' => $optionList])
            ->willReturn([$condition]);

        $ruleRepository
            ->expects($this->once())
            ->method('usesAnyConditionValue')
            ->with([0], 'MG')
            ->willReturn(true);

        $resultFieldRepository->expects($this->never())->method('findBy');

        $service = new DecisionEngineIntegrityService(
            $conditionRepository,
            $resultFieldRepository,
            $dataSourceRepository,
            $ruleRepository,
            $evaluationRepository,
            null,
            null,
            null
        );

        $this->expectException(BusinessRuleViolationException::class);
        $this->expectExceptionMessage('Nao e possivel excluir um item de lista utilizado em regras.');

        $service->assertOptionListItemCanBeDeleted($optionListItem);
    }

    public function testAssertRuleCanBeDeletedRejectsEvaluationHistoryUsage(): void
    {
        $rule = new DecisionRule();
        $conditionRepository = $this->createMock(ConditionRepository::class);
        $resultFieldRepository = $this->createMock(ResultFieldRepository::class);
        $dataSourceRepository = $this->createMock(DataSourceRepository::class);
        $ruleRepository = $this->createMock(DecisionRuleRepository::class);
        $evaluationRepository = $this->createMock(DecisionEvaluationRepository::class);

        $evaluationRepository
            ->expects($this->once())
            ->method('usesRule')
            ->with($rule)
            ->willReturn(true);

        $service = new DecisionEngineIntegrityService($conditionRepository, $resultFieldRepository, $dataSourceRepository, $ruleRepository, $evaluationRepository);

        $this->expectException(BusinessRuleViolationException::class);
        $this->expectExceptionMessage('Nao e possivel excluir uma regra associada ao historico de avaliacoes.');

        $service->assertRuleCanBeDeleted($rule);
    }

    public function testAssertRuleCanBeExpiredRejectsPastDate(): void
    {
        $rule = (new DecisionRule())->setValidFrom(new \DateTimeImmutable('-1 day'));
        $conditionRepository = $this->createMock(ConditionRepository::class);
        $resultFieldRepository = $this->createMock(ResultFieldRepository::class);
        $dataSourceRepository = $this->createMock(DataSourceRepository::class);
        $ruleRepository = $this->createMock(DecisionRuleRepository::class);
        $evaluationRepository = $this->createMock(DecisionEvaluationRepository::class);

        $service = new DecisionEngineIntegrityService($conditionRepository, $resultFieldRepository, $dataSourceRepository, $ruleRepository, $evaluationRepository);

        $this->expectException(BusinessRuleViolationException::class);
        $this->expectExceptionMessage('A vigencia final da regra nao pode ser informada no passado.');

        $service->assertRuleCanBeExpired($rule, new \DateTimeImmutable('-5 minutes'));
    }

    public function testAssertRuleCanBeExpiredRejectsRuleAlreadyEnded(): void
    {
        $rule = (new DecisionRule())
            ->setValidFrom(new \DateTimeImmutable('-1 day'))
            ->setValidUntil(new \DateTimeImmutable('+1 day'));
        $conditionRepository = $this->createMock(ConditionRepository::class);
        $resultFieldRepository = $this->createMock(ResultFieldRepository::class);
        $dataSourceRepository = $this->createMock(DataSourceRepository::class);
        $ruleRepository = $this->createMock(DecisionRuleRepository::class);
        $evaluationRepository = $this->createMock(DecisionEvaluationRepository::class);

        $service = new DecisionEngineIntegrityService($conditionRepository, $resultFieldRepository, $dataSourceRepository, $ruleRepository, $evaluationRepository);

        $this->expectException(BusinessRuleViolationException::class);
        $this->expectExceptionMessage('Esta regra ja possui vigencia final definida.');

        $service->assertRuleCanBeExpired($rule, new \DateTimeImmutable('+2 days'));
    }

    public function testAssertDataSourceCanBeDeletedRejectsConditionUsage(): void
    {
        $dataSource = new DataSource();
        $conditionRepository = $this->createMock(ConditionRepository::class);
        $resultFieldRepository = $this->createMock(ResultFieldRepository::class);
        $dataSourceRepository = $this->createMock(DataSourceRepository::class);
        $ruleRepository = $this->createMock(DecisionRuleRepository::class);
        $evaluationRepository = $this->createMock(DecisionEvaluationRepository::class);

        $conditionRepository
            ->expects($this->once())
            ->method('usesDataSource')
            ->with($dataSource)
            ->willReturn(true);

        $resultFieldRepository->expects($this->never())->method('usesDataSource');

        $service = new DecisionEngineIntegrityService($conditionRepository, $resultFieldRepository, $dataSourceRepository, $ruleRepository, $evaluationRepository);

        $this->expectException(BusinessRuleViolationException::class);
        $this->expectExceptionMessage('Nao e possivel excluir uma fonte de dados associada a condicoes.');

        $service->assertDataSourceCanBeDeleted($dataSource);
    }

    public function testAssertDatabaseRepositoryCanBeDeletedRejectsDataSourceUsage(): void
    {
        $repository = new DatabaseRepository();
        $conditionRepository = $this->createMock(ConditionRepository::class);
        $resultFieldRepository = $this->createMock(ResultFieldRepository::class);
        $dataSourceRepository = $this->createMock(DataSourceRepository::class);
        $ruleRepository = $this->createMock(DecisionRuleRepository::class);
        $evaluationRepository = $this->createMock(DecisionEvaluationRepository::class);

        $dataSourceRepository
            ->expects($this->once())
            ->method('usesDatabaseRepository')
            ->with($repository)
            ->willReturn(true);

        $service = new DecisionEngineIntegrityService($conditionRepository, $resultFieldRepository, $dataSourceRepository, $ruleRepository, $evaluationRepository);

        $this->expectException(BusinessRuleViolationException::class);
        $this->expectExceptionMessage('Nao e possivel excluir um repositorio BD associado a fontes de dados.');

        $service->assertDatabaseRepositoryCanBeDeleted($repository);
    }

    public function testAssertApiRepositoryCanBeDeletedRejectsDataSourceUsage(): void
    {
        $repository = new ApiRepository();
        $conditionRepository = $this->createMock(ConditionRepository::class);
        $resultFieldRepository = $this->createMock(ResultFieldRepository::class);
        $dataSourceRepository = $this->createMock(DataSourceRepository::class);
        $ruleRepository = $this->createMock(DecisionRuleRepository::class);
        $evaluationRepository = $this->createMock(DecisionEvaluationRepository::class);

        $dataSourceRepository
            ->expects($this->once())
            ->method('usesApiRepository')
            ->with($repository)
            ->willReturn(true);

        $service = new DecisionEngineIntegrityService($conditionRepository, $resultFieldRepository, $dataSourceRepository, $ruleRepository, $evaluationRepository);

        $this->expectException(BusinessRuleViolationException::class);
        $this->expectExceptionMessage('Nao e possivel excluir um repositorio API associado a fontes de dados.');

        $service->assertApiRepositoryCanBeDeleted($repository);
    }

    public function testAssertParameterGroupCanBeDeletedRejectsParameterUsage(): void
    {
        $parameterGroup = new ParameterGroup();
        $conditionRepository = $this->createMock(ConditionRepository::class);
        $resultFieldRepository = $this->createMock(ResultFieldRepository::class);
        $dataSourceRepository = $this->createMock(DataSourceRepository::class);
        $ruleRepository = $this->createMock(DecisionRuleRepository::class);
        $evaluationRepository = $this->createMock(DecisionEvaluationRepository::class);
        $parameterRepository = $this->createMock(ParameterRepository::class);

        $parameterRepository
            ->expects($this->once())
            ->method('usesParameterGroup')
            ->with($parameterGroup)
            ->willReturn(true);

        $service = new DecisionEngineIntegrityService(
            $conditionRepository,
            $resultFieldRepository,
            $dataSourceRepository,
            $ruleRepository,
            $evaluationRepository,
            $parameterRepository
        );

        $this->expectException(BusinessRuleViolationException::class);
        $this->expectExceptionMessage('Nao e possivel excluir um grupo de parametros associado a parametros.');

        $service->assertParameterGroupCanBeDeleted($parameterGroup);
    }

    public function testAssertParameterCanBeDeletedRejectsConditionUsage(): void
    {
        $parameter = new Parameter();
        $conditionRepository = $this->createMock(ConditionRepository::class);
        $resultFieldRepository = $this->createMock(ResultFieldRepository::class);
        $dataSourceRepository = $this->createMock(DataSourceRepository::class);
        $ruleRepository = $this->createMock(DecisionRuleRepository::class);
        $evaluationRepository = $this->createMock(DecisionEvaluationRepository::class);

        $conditionRepository
            ->expects($this->once())
            ->method('count')
            ->with(['parameter' => $parameter])
            ->willReturn(1);

        $service = new DecisionEngineIntegrityService($conditionRepository, $resultFieldRepository, $dataSourceRepository, $ruleRepository, $evaluationRepository);

        $this->expectException(BusinessRuleViolationException::class);
        $this->expectExceptionMessage('Nao e possivel excluir um parametro associado a condicoes.');

        $service->assertParameterCanBeDeleted($parameter);
    }

    public function testAssertParameterCanBeDeletedAllowsParameterWithoutChildren(): void
    {
        $parameter = new Parameter();
        $conditionRepository = $this->createMock(ConditionRepository::class);
        $resultFieldRepository = $this->createMock(ResultFieldRepository::class);
        $dataSourceRepository = $this->createMock(DataSourceRepository::class);
        $ruleRepository = $this->createMock(DecisionRuleRepository::class);
        $evaluationRepository = $this->createMock(DecisionEvaluationRepository::class);

        $conditionRepository->expects($this->once())->method('count')->with(['parameter' => $parameter])->willReturn(0);
        $resultFieldRepository->expects($this->once())->method('count')->with(['parameter' => $parameter])->willReturn(0);
        $ruleRepository->expects($this->once())->method('count')->with(['parameter' => $parameter])->willReturn(0);
        $evaluationRepository->expects($this->once())->method('count')->with(['parameter' => $parameter])->willReturn(0);

        $service = new DecisionEngineIntegrityService($conditionRepository, $resultFieldRepository, $dataSourceRepository, $ruleRepository, $evaluationRepository);

        $service->assertParameterCanBeDeleted($parameter);

        $this->addToAssertionCount(1);
    }

    private function createParameterWithId(int $id): Parameter
    {
        $parameter = (new Parameter())
            ->setCode('PARAM_' . $id)
            ->setName('Parametro ' . $id);

        $this->setEntityId($parameter, $id);

        return $parameter;
    }

    private function setEntityId(object $entity, int $id): void
    {
        $reflection = new \ReflectionObject($entity);
        $property = $reflection->getProperty('id');
        $property->setValue($entity, $id);
    }
}
