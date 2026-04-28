<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\TenantProviderInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/tenant_provider')]
final class TenantProviderController extends AbstractController
{
    public function __construct(private readonly TenantProviderInterface $tenantProvider)
    {
    }

    #[Route('/tenants', methods: ['GET'])]
    public function tenants(): JsonResponse
    {
        try {
            return $this->json([
                'member' => array_map(static fn ($tenant): array => $tenant->toArray(), $this->tenantProvider->listTenants()),
            ]);
        } catch (\RuntimeException $exception) {
            return $this->json(['error' => $exception->getMessage()], 422);
        }
    }
}
