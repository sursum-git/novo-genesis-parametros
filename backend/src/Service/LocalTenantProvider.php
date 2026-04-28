<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\SystemTenant;
use App\Model\TenantProviderTenant;
use App\Model\TenantSourceMode;
use Doctrine\ORM\EntityManagerInterface;

final class LocalTenantProvider implements TenantProviderInterface
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function listTenants(): array
    {
        $tenants = $this->entityManager->getRepository(SystemTenant::class)->findBy([], ['name' => 'ASC', 'customCode' => 'ASC']);

        return array_map(fn (SystemTenant $tenant): TenantProviderTenant => $this->mapTenant($tenant), $tenants);
    }

    public function findByCustomCode(string $customCode): ?TenantProviderTenant
    {
        $tenant = $this->entityManager->getRepository(SystemTenant::class)->findOneBy(['customCode' => trim($customCode)]);

        return $tenant instanceof SystemTenant ? $this->mapTenant($tenant) : null;
    }

    private function mapTenant(SystemTenant $tenant): TenantProviderTenant
    {
        return new TenantProviderTenant(
            id: $tenant->getId(),
            customCode: $tenant->getCustomCode(),
            name: $tenant->getName(),
            description: $tenant->getDescription(),
            segmentName: $tenant->getSegmentName(),
            databaseName: $tenant->getDatabaseName(),
            databasePath: $tenant->getDatabasePath(),
            siStatus: $tenant->getSiStatus(),
            startDate: $tenant->getStartDate()?->format('Y-m-d'),
            endDate: $tenant->getEndDate()?->format('Y-m-d'),
            systemTenantTemplateId: $tenant->getSystemTenantTemplateId(),
            source: TenantSourceMode::LOCAL,
        );
    }
}
