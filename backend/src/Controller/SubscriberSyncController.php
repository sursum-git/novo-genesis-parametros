<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Subscriber;
use App\Entity\SynchronizationPending;
use App\Service\SubscriberPendingApplier;
use App\Validation\SubscriberMessages;
use App\Validation\SynchronizationMessages;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/subscriber_sync')]
final class SubscriberSyncController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly SubscriberPendingApplier $pendingApplier,
    ) {
    }

    #[Route('/pending', methods: ['GET'])]
    public function pending(Request $request): JsonResponse
    {
        $subscriber = $this->requireSubscriber((string) $request->query->get('subscriberCode', ''));
        $statuses = [
            SynchronizationPending::STATUS_PENDING,
            SynchronizationPending::STATUS_AWAITING_ACCEPTANCE,
            SynchronizationPending::STATUS_ACCEPTED,
        ];

        $items = $this->entityManager->createQueryBuilder()
            ->select('pending')
            ->from(SynchronizationPending::class, 'pending')
            ->andWhere('pending.subscriber = :subscriber')
            ->andWhere('pending.status IN (:statuses)')
            ->setParameter('subscriber', $subscriber)
            ->setParameter('statuses', $statuses)
            ->orderBy('pending.createdAt', 'ASC')
            ->addOrderBy('pending.id', 'ASC')
            ->getQuery()
            ->getResult();

        return $this->json([
            'subscriberCode' => $subscriber->getCode(),
            'items' => array_map(fn (SynchronizationPending $pending): array => $this->serializePending($pending), $items),
        ]);
    }

    #[Route('/pending/{id}/accept', methods: ['POST'])]
    public function accept(int $id, Request $request): JsonResponse
    {
        $pending = $this->requirePendingForSubscriber($id, $this->readSubscriberCode($request));
        $pending
            ->setStatus(SynchronizationPending::STATUS_ACCEPTED)
            ->setAcceptedAt(new \DateTimeImmutable());
        $this->entityManager->flush();

        return $this->json($this->serializePending($pending));
    }

    #[Route('/pending/{id}/reject', methods: ['POST'])]
    public function reject(int $id, Request $request): JsonResponse
    {
        $pending = $this->requirePendingForSubscriber($id, $this->readSubscriberCode($request));
        $pending
            ->setStatus(SynchronizationPending::STATUS_REJECTED)
            ->setErrorMessage($this->readOptionalMessage($request));
        $this->entityManager->flush();

        return $this->json($this->serializePending($pending));
    }

    #[Route('/pending/{id}/applied', methods: ['POST'])]
    public function applied(int $id, Request $request): JsonResponse
    {
        $pending = $this->requirePendingForSubscriber($id, $this->readSubscriberCode($request));
        $pending
            ->setStatus(SynchronizationPending::STATUS_APPLIED)
            ->setAppliedAt(new \DateTimeImmutable())
            ->setErrorMessage(null);
        $this->entityManager->flush();

        return $this->json($this->serializePending($pending));
    }

    #[Route('/pending/{id}/error', methods: ['POST'])]
    public function error(int $id, Request $request): JsonResponse
    {
        $pending = $this->requirePendingForSubscriber($id, $this->readSubscriberCode($request));
        $pending
            ->setStatus(SynchronizationPending::STATUS_ERROR)
            ->setErrorMessage($this->readOptionalMessage($request) ?? SynchronizationMessages::SUBSCRIBER_REPORTED_ERROR);
        $this->entityManager->flush();

        return $this->json($this->serializePending($pending));
    }

    #[Route('/apply-local', methods: ['POST'])]
    public function applyLocal(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);
        if (!is_array($payload)) {
            return $this->json(['error' => SynchronizationMessages::APPLIER_INVALID_PAYLOAD], 422);
        }

        try {
            return $this->json($this->pendingApplier->apply($payload));
        } catch (\InvalidArgumentException $exception) {
            return $this->json(['error' => $exception->getMessage()], 422);
        }
    }

    private function requirePendingForSubscriber(int $id, string $subscriberCode): SynchronizationPending
    {
        $subscriber = $this->requireSubscriber($subscriberCode);
        $pending = $this->entityManager->getRepository(SynchronizationPending::class)->find($id);
        if (!$pending instanceof SynchronizationPending || $pending->getSubscriber()?->getId() !== $subscriber->getId()) {
            throw $this->createNotFoundException(SynchronizationMessages::SUBSCRIBER_PENDING_NOT_FOUND);
        }

        return $pending;
    }

    private function requireSubscriber(string $subscriberCode): Subscriber
    {
        $subscriberCode = trim($subscriberCode);
        $subscriber = $this->entityManager->getRepository(Subscriber::class)->findOneBy(['code' => $subscriberCode, 'active' => true]);
        if (!$subscriber instanceof Subscriber) {
            throw $this->createNotFoundException(SubscriberMessages::NOT_FOUND);
        }

        return $subscriber;
    }

    private function readSubscriberCode(Request $request): string
    {
        $payload = json_decode($request->getContent(), true);
        if (is_array($payload) && isset($payload['subscriberCode'])) {
            return (string) $payload['subscriberCode'];
        }

        return (string) $request->query->get('subscriberCode', '');
    }

    private function readOptionalMessage(Request $request): ?string
    {
        $payload = json_decode($request->getContent(), true);
        if (is_array($payload) && isset($payload['message'])) {
            $message = trim((string) $payload['message']);
            return '' === $message ? null : $message;
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializePending(SynchronizationPending $pending): array
    {
        return [
            'id' => $pending->getId(),
            'status' => $pending->getStatus(),
            'operation' => $pending->getOperation(),
            'sourceObjectType' => $pending->getSourceObjectType(),
            'sourceObjectId' => $pending->getSourceObjectId(),
            'parameterId' => $pending->getParameter()?->getId(),
            'parameterCode' => $pending->getParameter()?->getCode(),
            'payload' => $pending->getPayload(),
            'createdAt' => $pending->getCreatedAt()->format(\DateTimeInterface::ATOM),
            'acceptedAt' => $pending->getAcceptedAt()?->format(\DateTimeInterface::ATOM),
            'appliedAt' => $pending->getAppliedAt()?->format(\DateTimeInterface::ATOM),
            'errorMessage' => $pending->getErrorMessage(),
        ];
    }
}
