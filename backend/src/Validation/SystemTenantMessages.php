<?php

declare(strict_types=1);

namespace App\Validation;

final class SystemTenantMessages
{
    public const UNIQUE_CUSTOM_CODE = 'Ja existe outro tenant com o mesmo codigo.';

    private function __construct()
    {
    }
}
