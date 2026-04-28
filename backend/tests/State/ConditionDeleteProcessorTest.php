<?php

declare(strict_types=1);

namespace App\Tests\State;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Condition;
use App\Exception\BusinessRuleViolationException;
use App\Service\DecisionEngineIntegrityService;
use App\Service\RuleLookupCacheInvalidator;
use App\State\ConditionDeleteProcessor;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class ConditionDeleteProcessorTest extends TestCase
{
    public function testProcessWrapsBusinessRuleViolationAsUnprocessableEntity(): void
    {
        $condition = new Condition();
        $integrityService = $this->createMock(DecisionEngineIntegrityService::class);
        $cacheInvalidator = $this->createMock(RuleLookupCacheInvalidator::class);
        $removeProcessor = $this->createMock(ProcessorInterface::class);

        $integrityService
            ->expects($this->once())
            ->method('assertConditionCanBeDeleted')
            ->with($condition)
            ->willThrowException(new BusinessRuleViolationException('Nao e possivel excluir uma condicao que ja esta em uso em regras.'));

        $removeProcessor->expects($this->never())->method('process');
        $cacheInvalidator->expects($this->never())->method('invalidateParameter');

        $processor = new ConditionDeleteProcessor($integrityService, $cacheInvalidator, $removeProcessor);

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage('Nao e possivel excluir uma condicao que ja esta em uso em regras.');

        $processor->process($condition, new Delete());
    }
}
