<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\TenantProviderTenant;

interface TenantProviderInterface
{
    /**
     * @return array<int, TenantProviderTenant>
     */
    public function listTenants(): array;

    public function findByCustomCode(string $customCode): ?TenantProviderTenant;
}
