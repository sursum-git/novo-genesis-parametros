<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\SynchronizationPending;
use App\Validation\SynchronizationMessages;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class SubscriberSyncPullService
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly SubscriberPendingApplier $pendingApplier,
    ) {
    }

    /**
     * @return array{subscriberCode:string,total:int,applied:int,accepted:int,skipped:int,errors:int,items:array<int, array<string, mixed>>}
     */
    public function synchronize(string $centralApiBaseUrl, string $subscriberCode, bool $autoAccept = false, int $limit = 0): array
    {
        $centralApiBaseUrl = rtrim($centralApiBaseUrl, '/');
        $subscriberCode = trim($subscriberCode);
        if ('' === $centralApiBaseUrl || '' === $subscriberCode) {
            throw new \InvalidArgumentException(SynchronizationMessages::PULL_REQUIRED_ARGUMENTS);
        }

        $pullResponse = $this->requestJson('GET', sprintf(
            '%s/subscriber_sync/pending?subscriberCode=%s',
            $centralApiBaseUrl,
            rawurlencode($subscriberCode),
        ));

        $items = $pullResponse['items'] ?? [];
        if (!is_array($items)) {
            throw new \RuntimeException(SynchronizationMessages::PULL_INVALID_PENDING_RESPONSE);
        }

        $summary = [
            'subscriberCode' => $subscriberCode,
            'total' => count($items),
            'applied' => 0,
            'accepted' => 0,
            'skipped' => 0,
            'errors' => 0,
            'items' => [],
        ];

        foreach (array_values($items) as $index => $pending) {
            if ($limit > 0 && $index >= $limit) {
                break;
            }

            if (!is_array($pending)) {
                continue;
            }

            $result = $this->processPending($centralApiBaseUrl, $subscriberCode, $pending, $autoAccept);
            $summary['items'][] = $result;
            $summary[$result['summaryKey']]++;
        }

        return $summary;
    }

    /**
     * @param array<string, mixed> $pending
     * @return array<string, mixed>
     */
    private function processPending(string $centralApiBaseUrl, string $subscriberCode, array $pending, bool $autoAccept): array
    {
        $pendingId = (int) ($pending['id'] ?? 0);
        $status = (string) ($pending['status'] ?? '');
        if ($pendingId < 1) {
            return [
                'summaryKey' => 'errors',
                'id' => null,
                'status' => 'error',
                'message' => SynchronizationMessages::PULL_PENDING_WITHOUT_ID,
            ];
        }

        if (SynchronizationPending::STATUS_AWAITING_ACCEPTANCE === $status) {
            if (!$autoAccept) {
                return [
                    'summaryKey' => 'skipped',
                    'id' => $pendingId,
                    'status' => 'skipped',
                    'message' => SynchronizationMessages::PULL_PENDING_AWAITING_ACCEPTANCE,
                ];
            }

            $pending = $this->requestJson('POST', $this->pendingActionUrl($centralApiBaseUrl, $pendingId, 'accept'), [
                'subscriberCode' => $subscriberCode,
            ]);
            $status = (string) ($pending['status'] ?? SynchronizationPending::STATUS_ACCEPTED);
        }

        if (!in_array($status, [SynchronizationPending::STATUS_PENDING, SynchronizationPending::STATUS_ACCEPTED], true)) {
            return [
                'summaryKey' => 'skipped',
                'id' => $pendingId,
                'status' => 'skipped',
                'message' => sprintf(SynchronizationMessages::PULL_PENDING_STATUS_SKIP, $status),
            ];
        }

        try {
            $applyResult = $this->pendingApplier->apply($pending);
            if (($applyResult['applied'] ?? false) !== true) {
                $message = (string) ($applyResult['message'] ?? SynchronizationMessages::PULL_LOCAL_APPLY_NOT_EXECUTED);
                $this->notifyError($centralApiBaseUrl, $pendingId, $subscriberCode, $message);

                return [
                    'summaryKey' => 'errors',
                    'id' => $pendingId,
                    'status' => 'error',
                    'message' => $message,
                    'result' => $applyResult,
                ];
            }

            $this->requestJson('POST', $this->pendingActionUrl($centralApiBaseUrl, $pendingId, 'applied'), [
                'subscriberCode' => $subscriberCode,
            ]);

            return [
                'summaryKey' => SynchronizationPending::STATUS_AWAITING_ACCEPTANCE === ((string) ($pending['status'] ?? '')) ? 'accepted' : 'applied',
                'id' => $pendingId,
                'status' => 'applied',
                'message' => SynchronizationMessages::PULL_LOCAL_APPLIED,
                'result' => $applyResult,
            ];
        } catch (\Throwable $exception) {
            $this->notifyError($centralApiBaseUrl, $pendingId, $subscriberCode, $exception->getMessage());

            return [
                'summaryKey' => 'errors',
                'id' => $pendingId,
                'status' => 'error',
                'message' => $exception->getMessage(),
            ];
        }
    }

    private function notifyError(string $centralApiBaseUrl, int $pendingId, string $subscriberCode, string $message): void
    {
        $this->requestJson('POST', $this->pendingActionUrl($centralApiBaseUrl, $pendingId, 'error'), [
            'subscriberCode' => $subscriberCode,
            'message' => $message,
        ]);
    }

    private function pendingActionUrl(string $centralApiBaseUrl, int $pendingId, string $action): string
    {
        return sprintf('%s/subscriber_sync/pending/%d/%s', $centralApiBaseUrl, $pendingId, $action);
    }

    /**
     * @param array<string, mixed>|null $payload
     * @return array<string, mixed>
     */
    private function requestJson(string $method, string $url, ?array $payload = null): array
    {
        $options = [
            'headers' => ['Accept' => 'application/json'],
        ];
        if (null !== $payload) {
            $options['headers']['Content-Type'] = 'application/json';
            $options['json'] = $payload;
        }

        $response = $this->httpClient->request($method, $url, $options);
        $statusCode = $response->getStatusCode();
        $data = $response->toArray(false);
        if ($statusCode < 200 || $statusCode >= 300) {
            $message = $data['error'] ?? $data['detail'] ?? $data['description'] ?? sprintf(SynchronizationMessages::PULL_HTTP_ERROR, $statusCode, $url);
            throw new \RuntimeException((string) $message);
        }

        return $data;
    }
}
