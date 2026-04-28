<?php

declare(strict_types=1);

namespace App\Tests\State;

use ApiPlatform\Metadata\Post;
use App\Dto\ExpireDecisionRuleInput;
use App\Entity\DecisionRule;
use App\Exception\BusinessRuleViolationException;
use App\Service\DecisionEngineIntegrityService;
use App\Service\RuleLookupCacheInvalidator;
use App\State\ExpireDecisionRuleProcessor;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class ExpireDecisionRuleProcessorTest extends TestCase
{
    public function testProcessUpdatesRuleWhenExpirationIsValid(): void
    {
        $rule = (new DecisionRule())->setValidFrom(new \DateTimeImmutable('-1 day'));
        $this->setEntityId($rule, 10);

        $input = new ExpireDecisionRuleInput();
        $input->validUntil = (new \DateTimeImmutable('+2 hours'))->format(DATE_ATOM);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $integrityService = $this->createMock(DecisionEngineIntegrityService::class);
        $cacheInvalidator = $this->createMock(RuleLookupCacheInvalidator::class);

        $entityManager
            ->expects($this->once())
            ->method('find')
            ->with(DecisionRule::class, 10)
            ->willReturn($rule);

        $integrityService
            ->expects($this->once())
            ->method('assertRuleCanBeExpired')
            ->with($rule, $this->isInstanceOf(\DateTimeImmutable::class));

        $entityManager->expects($this->once())->method('flush');
        $cacheInvalidator
            ->expects($this->once())
            ->method('invalidateParameter')
            ->with(null);

        $processor = new ExpireDecisionRuleProcessor($entityManager, $integrityService, $cacheInvalidator);
        $result = $processor->process($input, new Post(), ['id' => 10]);

        self::assertSame($rule, $result);
        self::assertInstanceOf(\DateTimeImmutable::class, $rule->getValidUntil());
    }

    public function testProcessWrapsBusinessRuleViolationAsUnprocessableEntity(): void
    {
        $rule = (new DecisionRule())->setValidFrom(new \DateTimeImmutable('-1 day'));
        $this->setEntityId($rule, 11);

        $input = new ExpireDecisionRuleInput();
        $input->validUntil = (new \DateTimeImmutable('+1 hour'))->format(DATE_ATOM);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $integrityService = $this->createMock(DecisionEngineIntegrityService::class);
        $cacheInvalidator = $this->createMock(RuleLookupCacheInvalidator::class);

        $entityManager
            ->expects($this->once())
            ->method('find')
            ->with(DecisionRule::class, 11)
            ->willReturn($rule);

        $integrityService
            ->expects($this->once())
            ->method('assertRuleCanBeExpired')
            ->with($rule, $this->isInstanceOf(\DateTimeImmutable::class))
            ->willThrowException(new BusinessRuleViolationException('Esta regra ja possui vigencia final definida.'));

        $entityManager->expects($this->never())->method('flush');
        $cacheInvalidator->expects($this->never())->method('invalidateParameter');

        $processor = new ExpireDecisionRuleProcessor($entityManager, $integrityService, $cacheInvalidator);

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage('Esta regra ja possui vigencia final definida.');

        $processor->process($input, new Post(), ['id' => 11]);
    }

    private function setEntityId(object $entity, int $id): void
    {
        $reflection = new \ReflectionObject($entity);
        $property = $reflection->getProperty('id');
        $property->setValue($entity, $id);
    }
}
