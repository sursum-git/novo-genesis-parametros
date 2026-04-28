<?php

declare(strict_types=1);

namespace App\Tests\State;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\OptionListItem;
use App\Exception\BusinessRuleViolationException;
use App\Service\DecisionEngineIntegrityService;
use App\State\OptionListItemDeleteProcessor;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class OptionListItemDeleteProcessorTest extends TestCase
{
    public function testProcessWrapsBusinessRuleViolationAsUnprocessableEntity(): void
    {
        $optionListItem = new OptionListItem();
        $integrityService = $this->createMock(DecisionEngineIntegrityService::class);
        $removeProcessor = $this->createMock(ProcessorInterface::class);

        $integrityService
            ->expects($this->once())
            ->method('assertOptionListItemCanBeDeleted')
            ->with($optionListItem)
            ->willThrowException(new BusinessRuleViolationException('Nao e possivel excluir um item de lista utilizado em regras.'));

        $removeProcessor->expects($this->never())->method('process');

        $processor = new OptionListItemDeleteProcessor($integrityService, $removeProcessor);

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage('Nao e possivel excluir um item de lista utilizado em regras.');

        $processor->process($optionListItem, new Delete());
    }
}
