<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\SystemSetting;
use App\Model\TenantProviderTenant;
use App\Model\TenantSourceMode;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Tools\DsnParser;

final class FiscalDatabaseTenantProvider implements TenantProviderInterface
{
    public function __construct(private readonly SystemSettingReader $settingReader)
    {
    }

    public function listTenants(): array
    {
        $rows = $this->createConnection()->fetchAllAssociative(
            'SELECT id, name, custom_code, description, segment_name, database_name, database_path, si_status, start_date, end_date, system_tenant_template_id FROM system_tenant ORDER BY name, custom_code'
        );

        return array_map(fn (array $row): TenantProviderTenant => $this->mapRow($row), $rows);
    }

    public function findByCustomCode(string $customCode): ?TenantProviderTenant
    {
        $row = $this->createConnection()->fetchAssociative(
            'SELECT id, name, custom_code, description, segment_name, database_name, database_path, si_status, start_date, end_date, system_tenant_template_id FROM system_tenant WHERE custom_code = :customCode',
            ['customCode' => trim($customCode)]
        );

        return is_array($row) ? $this->mapRow($row) : null;
    }

    private function createConnection(): Connection
    {
        $dsn = $this->settingReader->getString(SystemSetting::TENANT_FISCAL_DB_DSN);
        if (null === $dsn) {
            throw new \RuntimeException('Configure TENANT_FISCAL_DB_DSN para usar TENANT_SOURCE_MODE=fiscal_db.');
        }

        $params = $this->parseConnectionParams($dsn);
        $user = $this->settingReader->getString(SystemSetting::TENANT_FISCAL_DB_USER);
        $password = $this->settingReader->getString(SystemSetting::TENANT_FISCAL_DB_PASSWORD);
        if (null !== $user) {
            $params['user'] = $user;
        }
        if (null !== $password) {
            $params['password'] = $password;
        }

        return DriverManager::getConnection($params);
    }

    /**
     * @return array<string, mixed>
     */
    private function parseConnectionParams(string $dsn): array
    {
        $parser = new DsnParser([
            'mysql' => 'pdo_mysql',
            'postgres' => 'pdo_pgsql',
            'postgresql' => 'pdo_pgsql',
            'sqlite' => 'pdo_sqlite',
            'sqlite3' => 'pdo_sqlite',
        ]);

        return $parser->parse($dsn);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function mapRow(array $row): TenantProviderTenant
    {
        return new TenantProviderTenant(
            id: isset($row['id']) ? (int) $row['id'] : null,
            customCode: (string) ($row['custom_code'] ?? ''),
            name: (string) ($row['name'] ?? ''),
            description: $this->nullableString($row['description'] ?? null),
            segmentName: $this->nullableString($row['segment_name'] ?? null),
            databaseName: $this->nullableString($row['database_name'] ?? null),
            databasePath: $this->nullableString($row['database_path'] ?? null),
            siStatus: (string) ($row['si_status'] ?? 'active'),
            startDate: $this->nullableString($row['start_date'] ?? null),
            endDate: $this->nullableString($row['end_date'] ?? null),
            systemTenantTemplateId: isset($row['system_tenant_template_id']) && null !== $row['system_tenant_template_id'] ? (int) $row['system_tenant_template_id'] : null,
            source: TenantSourceMode::FISCAL_DATABASE,
        );
    }

    private function nullableString(mixed $value): ?string
    {
        return null === $value ? null : (string) $value;
    }
}
