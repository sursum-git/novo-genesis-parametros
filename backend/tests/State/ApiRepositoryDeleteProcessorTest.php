<?php

declare(strict_types=1);

namespace App\Tests\State;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\ApiRepository;
use App\Exception\BusinessRuleViolationException;
use App\Service\DecisionEngineIntegrityService;
use App\State\ApiRepositoryDeleteProcessor;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class ApiRepositoryDeleteProcessorTest extends TestCase
{
    public function testProcessWrapsBusinessRuleViolationAsUnprocessableEntity(): void
    {
        $repository = new ApiRepository();
        $integrityService = $this->createMock(DecisionEngineIntegrityService::class);
        $removeProcessor = $this->createMock(ProcessorInterface::class);

        $integrityService
            ->expects($this->once())
            ->method('assertApiRepositoryCanBeDeleted')
            ->with($repository)
            ->willThrowException(new BusinessRuleViolationException('Nao e possivel excluir um repositorio API associado a fontes de dados.'));

        $removeProcessor->expects($this->never())->method('process');

        $processor = new ApiRepositoryDeleteProcessor($integrityService, $removeProcessor);

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage('Nao e possivel excluir um repositorio API associado a fontes de dados.');

        $processor->process($repository, new Delete());
    }
}
