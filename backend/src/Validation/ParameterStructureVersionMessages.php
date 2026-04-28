<?php

declare(strict_types=1);

namespace App\Validation;

final class ParameterStructureVersionMessages
{
    public const UNIQUE_VERSION_NUMBER = 'Ja existe outra versao estrutural com este numero para o parametro.';

    private function __construct()
    {
    }
}
