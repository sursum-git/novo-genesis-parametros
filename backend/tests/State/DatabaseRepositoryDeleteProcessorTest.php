<?php

declare(strict_types=1);

namespace App\Tests\State;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\DatabaseRepository;
use App\Exception\BusinessRuleViolationException;
use App\Service\DecisionEngineIntegrityService;
use App\State\DatabaseRepositoryDeleteProcessor;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class DatabaseRepositoryDeleteProcessorTest extends TestCase
{
    public function testProcessWrapsBusinessRuleViolationAsUnprocessableEntity(): void
    {
        $repository = new DatabaseRepository();
        $integrityService = $this->createMock(DecisionEngineIntegrityService::class);
        $removeProcessor = $this->createMock(ProcessorInterface::class);

        $integrityService
            ->expects($this->once())
            ->method('assertDatabaseRepositoryCanBeDeleted')
            ->with($repository)
            ->willThrowException(new BusinessRuleViolationException('Nao e possivel excluir um repositorio BD associado a fontes de dados.'));

        $removeProcessor->expects($this->never())->method('process');

        $processor = new DatabaseRepositoryDeleteProcessor($integrityService, $removeProcessor);

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage('Nao e possivel excluir um repositorio BD associado a fontes de dados.');

        $processor->process($repository, new Delete());
    }
}
