<?php

declare(strict_types=1);

namespace App\Model;

final class TenantSourceMode
{
    public const LOCAL = 'local';
    public const FISCAL_DATABASE = 'fiscal_db';
    public const API = 'api';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return [self::LOCAL, self::FISCAL_DATABASE, self::API];
    }

    private function __construct()
    {
    }
}
