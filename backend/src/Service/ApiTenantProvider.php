<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\SystemSetting;
use App\Model\TenantProviderTenant;
use App\Model\TenantSourceMode;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class ApiTenantProvider implements TenantProviderInterface
{
    public function __construct(
        private readonly SystemSettingReader $settingReader,
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    public function listTenants(): array
    {
        $url = $this->requireSetting(SystemSetting::TENANT_API_LIST_URL, 'Configure TENANT_API_LIST_URL para usar TENANT_SOURCE_MODE=api.');
        $payload = $this->requestJson($url);

        return array_values(array_filter(array_map(
            fn (array $item): ?TenantProviderTenant => $this->mapItem($item),
            $this->extractCollection($payload)
        )));
    }

    public function findByCustomCode(string $customCode): ?TenantProviderTenant
    {
        $customCode = trim($customCode);
        $findUrl = $this->settingReader->getString(SystemSetting::TENANT_API_FIND_URL);
        if (null !== $findUrl) {
            $payload = $this->requestJson(str_replace('{customCode}', rawurlencode($customCode), $findUrl));
            $item = $this->extractSingleItem($payload);

            return null === $item ? null : $this->mapItem($item);
        }

        foreach ($this->listTenants() as $tenant) {
            if ($tenant->customCode === $customCode) {
                return $tenant;
            }
        }

        return null;
    }

    private function requireSetting(string $code, string $message): string
    {
        $value = $this->settingReader->getString($code);
        if (null === $value) {
            throw new \RuntimeException($message);
        }

        return $value;
    }

    /**
     * @return array<string, mixed>
     */
    private function requestJson(string $url): array
    {
        $response = $this->httpClient->request('GET', $url, [
            'headers' => array_merge(['Accept' => 'application/json'], $this->readHeaders()),
        ]);
        $statusCode = $response->getStatusCode();
        $payload = $response->toArray(false);
        if ($statusCode < 200 || $statusCode >= 300) {
            $message = $payload['error'] ?? $payload['detail'] ?? $payload['description'] ?? sprintf('Falha ao consultar tenants por API. HTTP %d.', $statusCode);
            throw new \RuntimeException((string) $message);
        }

        return $payload;
    }

    /**
     * @return array<string, string>
     */
    private function readHeaders(): array
    {
        $headersText = $this->settingReader->getString(SystemSetting::TENANT_API_HEADERS);
        if (null === $headersText) {
            return [];
        }

        $headers = json_decode($headersText, true);
        if (!is_array($headers)) {
            throw new \RuntimeException('TENANT_API_HEADERS deve ser um JSON objeto com cabecalhos HTTP.');
        }

        $normalized = [];
        foreach ($headers as $name => $value) {
            if (!is_string($name) || '' === trim($name) || null === $value) {
                continue;
            }

            $normalized[$name] = (string) $value;
        }

        return $normalized;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<int, array<string, mixed>>
     */
    private function extractCollection(array $payload): array
    {
        $items = $payload['member'] ?? $payload['items'] ?? $payload['data'] ?? $payload['tenants'] ?? $payload;
        if (!is_array($items)) {
            return [];
        }

        return array_values(array_filter($items, static fn (mixed $item): bool => is_array($item)));
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>|null
     */
    private function extractSingleItem(array $payload): ?array
    {
        $item = $payload['tenant'] ?? $payload['item'] ?? $payload['data'] ?? $payload;
        if (is_array($item) && $this->hasTenantIdentity($item)) {
            return $item;
        }

        $items = $this->extractCollection($payload);

        return $items[0] ?? null;
    }

    /**
     * @param array<string, mixed> $item
     */
    private function mapItem(array $item): ?TenantProviderTenant
    {
        $customCode = $this->stringValue($item, 'customCode', 'custom_code', 'code');
        $name = $this->stringValue($item, 'name', 'tenantName', 'tenant_name');
        if ('' === $customCode || '' === $name) {
            return null;
        }

        return new TenantProviderTenant(
            id: $this->intValue($item, 'id'),
            customCode: $customCode,
            name: $name,
            description: $this->nullableStringValue($item, 'description'),
            segmentName: $this->nullableStringValue($item, 'segmentName', 'segment_name'),
            databaseName: $this->nullableStringValue($item, 'databaseName', 'database_name'),
            databasePath: $this->nullableStringValue($item, 'databasePath', 'database_path'),
            siStatus: $this->stringValue($item, 'siStatus', 'si_status') ?: 'active',
            startDate: $this->nullableStringValue($item, 'startDate', 'start_date'),
            endDate: $this->nullableStringValue($item, 'endDate', 'end_date'),
            systemTenantTemplateId: $this->intValue($item, 'systemTenantTemplateId', 'system_tenant_template_id'),
            source: TenantSourceMode::API,
        );
    }

    /**
     * @param array<string, mixed> $item
     */
    private function hasTenantIdentity(array $item): bool
    {
        return '' !== $this->stringValue($item, 'customCode', 'custom_code', 'code');
    }

    /**
     * @param array<string, mixed> $item
     */
    private function stringValue(array $item, string ...$keys): string
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $item) && null !== $item[$key]) {
                return trim((string) $item[$key]);
            }
        }

        return '';
    }

    /**
     * @param array<string, mixed> $item
     */
    private function nullableStringValue(array $item, string ...$keys): ?string
    {
        $value = $this->stringValue($item, ...$keys);

        return '' === $value ? null : $value;
    }

    /**
     * @param array<string, mixed> $item
     */
    private function intValue(array $item, string ...$keys): ?int
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $item) && null !== $item[$key] && '' !== $item[$key]) {
                return (int) $item[$key];
            }
        }

        return null;
    }
}
