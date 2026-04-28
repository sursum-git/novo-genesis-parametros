<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\SynchronizationPending;
use App\Entity\SynchronizationPolicy;
use App\Validation\SynchronizationMessages;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class SynchronizationPolicyDeleteProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        #[Autowire(service: 'api_platform.doctrine.orm.state.remove_processor')]
        private readonly ProcessorInterface $removeProcessor,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        if ($data instanceof SynchronizationPolicy
            && $this->entityManager->getRepository(SynchronizationPending::class)->count(['policy' => $data]) > 0
        ) {
            throw new UnprocessableEntityHttpException(SynchronizationMessages::POLICY_DELETE_HAS_PENDINGS);
        }

        return $this->removeProcessor->process($data, $operation, $uriVariables, $context);
    }
}
