<?php

declare(strict_types=1);

namespace App\Tests\State;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\DecisionRule;
use App\Exception\BusinessRuleViolationException;
use App\Service\DecisionEngineIntegrityService;
use App\Service\RuleLookupCacheInvalidator;
use App\State\DecisionRuleDeleteProcessor;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class DecisionRuleDeleteProcessorTest extends TestCase
{
    public function testProcessWrapsBusinessRuleViolationAsUnprocessableEntity(): void
    {
        $rule = new DecisionRule();
        $integrityService = $this->createMock(DecisionEngineIntegrityService::class);
        $cacheInvalidator = $this->createMock(RuleLookupCacheInvalidator::class);
        $removeProcessor = $this->createMock(ProcessorInterface::class);

        $integrityService
            ->expects($this->once())
            ->method('assertRuleCanBeDeleted')
            ->with($rule)
            ->willThrowException(new BusinessRuleViolationException('Nao e possivel excluir uma regra associada ao historico de avaliacoes.'));

        $removeProcessor->expects($this->never())->method('process');
        $cacheInvalidator->expects($this->never())->method('invalidateParameter');

        $processor = new DecisionRuleDeleteProcessor($integrityService, $cacheInvalidator, $removeProcessor);

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage('Nao e possivel excluir uma regra associada ao historico de avaliacoes.');

        $processor->process($rule, new Delete());
    }
}
