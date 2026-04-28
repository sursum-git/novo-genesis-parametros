<?php

declare(strict_types=1);

namespace App\Tests\State;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Outcome;
use App\Exception\BusinessRuleViolationException;
use App\Service\DecisionEngineIntegrityService;
use App\State\OutcomeDeleteProcessor;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class OutcomeDeleteProcessorTest extends TestCase
{
    public function testProcessWrapsBusinessRuleViolationAsUnprocessableEntity(): void
    {
        $outcome = new Outcome();
        $integrityService = $this->createMock(DecisionEngineIntegrityService::class);
        $removeProcessor = $this->createMock(ProcessorInterface::class);

        $integrityService
            ->expects($this->once())
            ->method('assertOutcomeCanBeDeleted')
            ->with($outcome)
            ->willThrowException(new BusinessRuleViolationException('Nao e possivel excluir uma combinacao de resultados associada a regras.'));

        $removeProcessor->expects($this->never())->method('process');

        $processor = new OutcomeDeleteProcessor($integrityService, $removeProcessor);

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage('Nao e possivel excluir uma combinacao de resultados associada a regras.');

        $processor->process($outcome, new Delete());
    }
}