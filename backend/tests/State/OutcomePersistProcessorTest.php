<?php

declare(strict_types=1);

namespace App\Tests\State;

use ApiPlatform\Metadata\Post;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Outcome;
use App\Exception\BusinessRuleViolationException;
use App\Service\DecisionEngineIntegrityService;
use App\Service\SynchronizationPendingService;
use App\State\OutcomePersistProcessor;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class OutcomePersistProcessorTest extends TestCase
{
    public function testProcessDelegatesToPersistProcessorWhenOutcomeIsValid(): void
    {
        $outcome = new Outcome();
        $integrityService = $this->createMock(DecisionEngineIntegrityService::class);
        $persistProcessor = $this->createMock(ProcessorInterface::class);
        $syncService = new SynchronizationPendingService($this->createMock(EntityManagerInterface::class));

        $integrityService
            ->expects($this->once())
            ->method('assertOutcomeCanBePersisted')
            ->with($outcome);

        $persistProcessor
            ->expects($this->once())
            ->method('process')
            ->with($outcome, $this->isInstanceOf(Post::class), [], [])
            ->willReturn($outcome);

        $processor = new OutcomePersistProcessor($integrityService, $syncService, $this->createMock(EntityManagerInterface::class), $persistProcessor);

        self::assertSame($outcome, $processor->process($outcome, new Post()));
    }

    public function testProcessWrapsBusinessRuleViolationAsUnprocessableEntity(): void
    {
        $outcome = new Outcome();
        $integrityService = $this->createMock(DecisionEngineIntegrityService::class);
        $persistProcessor = $this->createMock(ProcessorInterface::class);
        $syncService = new SynchronizationPendingService($this->createMock(EntityManagerInterface::class));

        $integrityService
            ->expects($this->once())
            ->method('assertOutcomeCanBePersisted')
            ->with($outcome)
            ->willThrowException(new BusinessRuleViolationException('Cadastre ao menos um campo de resultado na combinacao.'));

        $persistProcessor->expects($this->never())->method('process');

        $processor = new OutcomePersistProcessor($integrityService, $syncService, $this->createMock(EntityManagerInterface::class), $persistProcessor);

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage('Cadastre ao menos um campo de resultado na combinacao.');

        $processor->process($outcome, new Post());
    }
}
