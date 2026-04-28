<?php

declare(strict_types=1);

namespace App\Validation;

final class OptionListItemMessages
{
    public const UNIQUE_CODE = 'Ja existe outro item com o mesmo codigo dentro da lista.';
    public const DELETE_BLOCKED_BY_RULE = 'Nao e possivel excluir um item de lista utilizado em regras.';
    public const DELETE_BLOCKED_BY_OUTCOME = 'Nao e possivel excluir um item de lista utilizado em combinacoes de resultados.';
    public const DELETE_BLOCKED_BY_VALIDATION = 'Nao e possivel excluir um item de lista utilizado em validacoes cruzadas.';
    public const DELETE_BLOCKED_BY_EVALUATION = 'Nao e possivel excluir um item de lista utilizado no historico de avaliacoes.';

    private function __construct()
    {
    }
}
