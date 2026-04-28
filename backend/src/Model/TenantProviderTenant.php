<?php

declare(strict_types=1);

namespace App\Model;

final class TenantProviderTenant
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $customCode,
        public readonly string $name,
        public readonly ?string $description = null,
        public readonly ?string $segmentName = null,
        public readonly ?string $databaseName = null,
        public readonly ?string $databasePath = null,
        public readonly string $siStatus = 'active',
        public readonly ?string $startDate = null,
        public readonly ?string $endDate = null,
        public readonly ?int $systemTenantTemplateId = null,
        public readonly string $source = TenantSourceMode::LOCAL,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'customCode' => $this->customCode,
            'name' => $this->name,
            'description' => $this->description,
            'segmentName' => $this->segmentName,
            'databaseName' => $this->databaseName,
            'databasePath' => $this->databasePath,
            'siStatus' => $this->siStatus,
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
            'systemTenantTemplateId' => $this->systemTenantTemplateId,
            'source' => $this->source,
        ];
    }
}
