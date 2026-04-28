<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\SystemSetting;
use App\Model\TenantSourceMode;

final class TenantSourceModeResolver
{
    public function __construct(private readonly SystemSettingReader $settingReader)
    {
    }

    public function resolve(): string
    {
        $value = strtolower(trim((string) $this->settingReader->getString(SystemSetting::TENANT_SOURCE_MODE, TenantSourceMode::LOCAL)));

        return in_array($value, TenantSourceMode::values(), true) ? $value : TenantSourceMode::LOCAL;
    }
}
