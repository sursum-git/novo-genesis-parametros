<?php

declare(strict_types=1);

namespace App\Tests\State;

use ApiPlatform\Metadata\Post;
use App\Dto\ResolveDecisionEvaluationInput;
use App\Entity\DecisionEvaluation;
use App\Entity\Parameter;
use App\Exception\BusinessRuleViolationException;
use App\Model\DecisionMatch;
use App\Service\RuleEvaluationService;
use App\State\ResolveDecisionEvaluationProcessor;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class ResolveDecisionEvaluationProcessorTest extends TestCase
{
    public function testProcessPersistsEvaluationWhenResolutionSucceeds(): void
    {
        $parameter = (new Parameter())->setCode('TRIB')->setName('Tributo');
        $this->setEntityId($parameter, 10);

        $ruleEvaluationService = $this->createMock(RuleEvaluationService::class);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $input = new ResolveDecisionEvaluationInput();
        $input->parameterId = 10;
        $input->values = [['conditionId' => 1, 'value' => 24]];

        $match = new DecisionMatch(
            true,
            null,
            null,
            [['conditionId' => 1, 'conditionName' => 'Idade', 'value' => 24]],
            [['resultFieldId' => 7, 'resultFieldName' => 'Aliquota', 'resultFieldCode' => 'ALIQ', 'value' => 18.0]],
            'Resultado encontrado.'
        );

        $entityManager
            ->expects($this->once())
            ->method('find')
            ->with(Parameter::class, 10)
            ->willReturn($parameter);

        $ruleEvaluationService
            ->expects($this->once())
            ->method('resolve')
            ->with(10, $input->values)
            ->willReturn($match);

        $entityManager
            ->expects($this->once())
            ->method('persist')
            ->with($this->isInstanceOf(DecisionEvaluation::class));

        $entityManager->expects($this->once())->method('flush');

        $processor = new ResolveDecisionEvaluationProcessor($ruleEvaluationService, $entityManager);
        $evaluation = $processor->process($input, new Post());

        self::assertTrue($evaluation->isMatched());
        self::assertSame(10, $evaluation->getParameter()?->getId());
        self::assertSame('Resultado encontrado.', $evaluation->getMessage());
        self::assertSame($match->inputValues, $evaluation->getInputValues());
        self::assertSame($match->outputValues, $evaluation->getOutputValues());
    }

    public function testProcessWrapsBusinessRuleViolationAsUnprocessableEntity(): void
    {
        $parameter = (new Parameter())->setCode('TRIB')->setName('Tributo');
        $this->setEntityId($parameter, 10);

        $ruleEvaluationService = $this->createMock(RuleEvaluationService::class);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $input = new ResolveDecisionEvaluationInput();
        $input->parameterId = 10;
        $input->values = [];

        $entityManager
            ->expects($this->once())
            ->method('find')
            ->with(Parameter::class, 10)
            ->willReturn($parameter);

        $ruleEvaluationService
            ->expects($this->once())
            ->method('resolve')
            ->with(10, [])
            ->willThrowException(new BusinessRuleViolationException('A condicao obrigatoria "Idade" nao foi informada.'));

        $entityManager->expects($this->never())->method('persist');
        $entityManager->expects($this->never())->method('flush');

        $processor = new ResolveDecisionEvaluationProcessor($ruleEvaluationService, $entityManager);

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage('A condicao obrigatoria "Idade" nao foi informada.');

        $processor->process($input, new Post());
    }

    private function setEntityId(object $entity, int $id): void
    {
        $reflection = new \ReflectionObject($entity);
        $property = $reflection->getProperty('id');
        $property->setValue($entity, $id);
    }
}