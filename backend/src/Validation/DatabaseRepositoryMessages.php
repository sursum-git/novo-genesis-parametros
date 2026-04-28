<?php

declare(strict_types=1);

namespace App\Validation;

final class DatabaseRepositoryMessages
{
    public const UNIQUE_CODE = 'Ja existe outro repositorio BD com o mesmo codigo.';
    public const DELETE_BLOCKED_BY_DATA_SOURCE = 'Nao e possivel excluir um repositorio BD associado a fontes de dados.';

    private function __construct()
    {
    }
}
