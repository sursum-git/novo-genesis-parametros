<?php

declare(strict_types=1);

namespace App\Tests\State;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\OptionList;
use App\Exception\BusinessRuleViolationException;
use App\Service\DecisionEngineIntegrityService;
use App\State\OptionListDeleteProcessor;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class OptionListDeleteProcessorTest extends TestCase
{
    public function testProcessWrapsBusinessRuleViolationAsUnprocessableEntity(): void
    {
        $optionList = new OptionList();
        $integrityService = $this->createMock(DecisionEngineIntegrityService::class);
        $removeProcessor = $this->createMock(ProcessorInterface::class);

        $integrityService
            ->expects($this->once())
            ->method('assertOptionListCanBeDeleted')
            ->with($optionList)
            ->willThrowException(new BusinessRuleViolationException('Nao e possivel excluir uma lista reutilizavel associada a condicoes.'));

        $removeProcessor->expects($this->never())->method('process');

        $processor = new OptionListDeleteProcessor($integrityService, $removeProcessor);

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage('Nao e possivel excluir uma lista reutilizavel associada a condicoes.');

        $processor->process($optionList, new Delete());
    }
}
