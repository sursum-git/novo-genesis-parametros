<?php

declare(strict_types=1);

namespace App\Validation;

final class SubscriberConnectionMessages
{
    public const UNIQUE_CODE = 'Ja existe outra conexao com o mesmo codigo para o assinante.';

    private function __construct()
    {
    }
}
