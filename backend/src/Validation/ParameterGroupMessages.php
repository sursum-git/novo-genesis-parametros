<?php

declare(strict_types=1);

namespace App\Validation;

final class ParameterGroupMessages
{
    public const UNIQUE_CODE = 'Ja existe outro grupo de parametros com o mesmo codigo.';
    public const DELETE_BLOCKED_BY_PARAMETER = 'Nao e possivel excluir um grupo de parametros associado a parametros.';

    private function __construct()
    {
    }
}
