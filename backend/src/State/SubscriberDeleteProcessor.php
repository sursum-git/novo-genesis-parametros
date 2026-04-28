<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Subscriber;
use App\Entity\SubscriberConnection;
use App\Entity\SynchronizationPending;
use App\Entity\SynchronizationPolicy;
use App\Validation\SubscriberMessages;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class SubscriberDeleteProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        #[Autowire(service: 'api_platform.doctrine.orm.state.remove_processor')]
        private readonly ProcessorInterface $removeProcessor,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        if ($data instanceof Subscriber) {
            if ($this->entityManager->getRepository(SubscriberConnection::class)->count(['subscriber' => $data]) > 0) {
                throw new UnprocessableEntityHttpException(SubscriberMessages::DELETE_HAS_CONNECTIONS);
            }

            if ($this->entityManager->getRepository(SynchronizationPolicy::class)->count(['subscriber' => $data]) > 0) {
                throw new UnprocessableEntityHttpException(SubscriberMessages::DELETE_HAS_POLICIES);
            }

            if ($this->entityManager->getRepository(SynchronizationPending::class)->count(['subscriber' => $data]) > 0) {
                throw new UnprocessableEntityHttpException(SubscriberMessages::DELETE_HAS_PENDINGS);
            }
        }

        return $this->removeProcessor->process($data, $operation, $uriVariables, $context);
    }
}
