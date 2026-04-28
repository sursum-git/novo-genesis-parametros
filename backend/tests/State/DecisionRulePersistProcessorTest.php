<?php

declare(strict_types=1);

namespace App\Tests\State;

use ApiPlatform\Metadata\Post;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\DecisionRule;
use App\Exception\BusinessRuleViolationException;
use App\Repository\ConditionRepository;
use App\Service\DecisionEngineIntegrityService;
use App\Service\DecisionRulePriorityService;
use App\Service\RuleLookupCacheInvalidator;
use App\Service\SynchronizationPendingService;
use App\State\DecisionRulePersistProcessor;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class DecisionRulePersistProcessorTest extends TestCase
{
    public function testProcessDelegatesToPersistProcessorWhenRuleIsValid(): void
    {
        $rule = new DecisionRule();
        $integrityService = $this->createMock(DecisionEngineIntegrityService::class);
        $conditionRepository = $this->createMock(ConditionRepository::class);
        $cacheInvalidator = $this->createMock(RuleLookupCacheInvalidator::class);
        $persistProcessor = $this->createMock(ProcessorInterface::class);
        $priorityService = new DecisionRulePriorityService($conditionRepository);
        $syncService = new SynchronizationPendingService($this->createMock(EntityManagerInterface::class));

        $integrityService
            ->expects($this->once())
            ->method('assertRuleCanBePersisted')
            ->with($rule);

        $persistProcessor
            ->expects($this->once())
            ->method('process')
            ->with($rule, $this->isInstanceOf(Post::class), [], [])
            ->willReturn($rule);

        $cacheInvalidator
            ->expects($this->once())
            ->method('invalidateParameter')
            ->with(null);

        $processor = new DecisionRulePersistProcessor($integrityService, $priorityService, $cacheInvalidator, $syncService, $this->createMock(EntityManagerInterface::class), $persistProcessor);

        self::assertSame($rule, $processor->process($rule, new Post()));
    }

    public function testProcessWrapsBusinessRuleViolationAsUnprocessableEntity(): void
    {
        $rule = new DecisionRule();
        $integrityService = $this->createMock(DecisionEngineIntegrityService::class);
        $conditionRepository = $this->createMock(ConditionRepository::class);
        $cacheInvalidator = $this->createMock(RuleLookupCacheInvalidator::class);
        $persistProcessor = $this->createMock(ProcessorInterface::class);
        $priorityService = new DecisionRulePriorityService($conditionRepository);
        $syncService = new SynchronizationPendingService($this->createMock(EntityManagerInterface::class));

        $integrityService
            ->expects($this->once())
            ->method('assertRuleCanBePersisted')
            ->with($rule)
            ->willThrowException(new BusinessRuleViolationException('A clausula 1 referencia uma condicao inexistente.'));

        $persistProcessor->expects($this->never())->method('process');
        $cacheInvalidator->expects($this->never())->method('invalidateParameter');

        $processor = new DecisionRulePersistProcessor($integrityService, $priorityService, $cacheInvalidator, $syncService, $this->createMock(EntityManagerInterface::class), $persistProcessor);

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage('A clausula 1 referencia uma condicao inexistente.');

        $processor->process($rule, new Post());
    }
}
