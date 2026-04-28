<?php

declare(strict_types=1);

namespace App\Tests\State;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\ParameterGroup;
use App\Exception\BusinessRuleViolationException;
use App\Service\DecisionEngineIntegrityService;
use App\State\ParameterGroupDeleteProcessor;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class ParameterGroupDeleteProcessorTest extends TestCase
{
    public function testProcessWrapsBusinessRuleViolationAsUnprocessableEntity(): void
    {
        $parameterGroup = new ParameterGroup();
        $integrityService = $this->createMock(DecisionEngineIntegrityService::class);
        $removeProcessor = $this->createMock(ProcessorInterface::class);

        $integrityService
            ->expects($this->once())
            ->method('assertParameterGroupCanBeDeleted')
            ->with($parameterGroup)
            ->willThrowException(new BusinessRuleViolationException('Nao e possivel excluir um grupo de parametros associado a parametros.'));

        $removeProcessor->expects($this->never())->method('process');

        $processor = new ParameterGroupDeleteProcessor($integrityService, $removeProcessor);

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage('Nao e possivel excluir um grupo de parametros associado a parametros.');

        $processor->process($parameterGroup, new Delete());
    }
}
