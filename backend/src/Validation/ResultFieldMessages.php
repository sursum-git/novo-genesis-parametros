<?php

declare(strict_types=1);

namespace App\Validation;

final class ResultFieldMessages
{
    public const UNIQUE_CODE = 'Ja existe outro campo de resultado com o mesmo codigo dentro do parametro.';
    public const NOT_PARAMETER_TYPE = 'Campo de resultado nao pode usar o tipo parametro.';
    public const STRUCTURE_VERSION_SAME_PARAMETER = 'A versao estrutural do campo de resultado deve pertencer ao mesmo parametro.';
    public const DELETE_BLOCKED_BY_OUTCOME = 'Nao e possivel excluir um campo de resultado associado a combinacoes de resultados.';
    public const DELETE_BLOCKED_BY_VALIDATION = 'Nao e possivel excluir um campo de resultado associado a validacoes cruzadas.';

    private function __construct()
    {
    }
}
