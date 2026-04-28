<?php

declare(strict_types=1);

namespace App\Tests\State;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\DataSource;
use App\Exception\BusinessRuleViolationException;
use App\Service\DecisionEngineIntegrityService;
use App\State\DataSourceDeleteProcessor;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class DataSourceDeleteProcessorTest extends TestCase
{
    public function testProcessWrapsBusinessRuleViolationAsUnprocessableEntity(): void
    {
        $dataSource = new DataSource();
        $integrityService = $this->createMock(DecisionEngineIntegrityService::class);
        $removeProcessor = $this->createMock(ProcessorInterface::class);

        $integrityService
            ->expects($this->once())
            ->method('assertDataSourceCanBeDeleted')
            ->with($dataSource)
            ->willThrowException(new BusinessRuleViolationException('Nao e possivel excluir uma fonte de dados associada a condicoes.'));

        $removeProcessor->expects($this->never())->method('process');

        $processor = new DataSourceDeleteProcessor($integrityService, $removeProcessor);

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage('Nao e possivel excluir uma fonte de dados associada a condicoes.');

        $processor->process($dataSource, new Delete());
    }
}
