<?php

declare(strict_types=1);

namespace App\Validation;

final class ApiRepositoryMessages
{
    public const UNIQUE_CODE = 'Ja existe outro repositorio API com o mesmo codigo.';
    public const DELETE_BLOCKED_BY_DATA_SOURCE = 'Nao e possivel excluir um repositorio API associado a fontes de dados.';

    private function __construct()
    {
    }
}
