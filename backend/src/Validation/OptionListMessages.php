<?php

declare(strict_types=1);

namespace App\Validation;

final class OptionListMessages
{
    public const UNIQUE_CODE = 'Ja existe outra lista com o mesmo codigo.';
    public const DELETE_BLOCKED_BY_CONDITION = 'Nao e possivel excluir uma lista reutilizavel associada a condicoes.';
    public const DELETE_BLOCKED_BY_RESULT_FIELD = 'Nao e possivel excluir uma lista reutilizavel associada a campos de resultado.';

    private function __construct()
    {
    }
}
