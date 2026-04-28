<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\TenantProviderTenant;
use App\Model\TenantSourceMode;

final class ConfigurableTenantProvider implements TenantProviderInterface
{
    public function __construct(
        private readonly TenantSourceModeResolver $sourceModeResolver,
        private readonly LocalTenantProvider $localTenantProvider,
        private readonly FiscalDatabaseTenantProvider $fiscalDatabaseTenantProvider,
        private readonly ApiTenantProvider $apiTenantProvider,
    ) {
    }

    public function listTenants(): array
    {
        return match ($this->sourceModeResolver->resolve()) {
            TenantSourceMode::LOCAL => $this->localTenantProvider->listTenants(),
            TenantSourceMode::FISCAL_DATABASE => $this->fiscalDatabaseTenantProvider->listTenants(),
            TenantSourceMode::API => $this->apiTenantProvider->listTenants(),
            default => $this->localTenantProvider->listTenants(),
        };
    }

    public function findByCustomCode(string $customCode): ?TenantProviderTenant
    {
        return match ($this->sourceModeResolver->resolve()) {
            TenantSourceMode::LOCAL => $this->localTenantProvider->findByCustomCode($customCode),
            TenantSourceMode::FISCAL_DATABASE => $this->fiscalDatabaseTenantProvider->findByCustomCode($customCode),
            TenantSourceMode::API => $this->apiTenantProvider->findByCustomCode($customCode),
            default => $this->localTenantProvider->findByCustomCode($customCode),
        };
    }
}
