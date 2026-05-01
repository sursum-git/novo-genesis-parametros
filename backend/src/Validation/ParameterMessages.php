<?php

declare(strict_types=1);

namespace App\Validation;

final class ParameterMessages
{
    public const UNIQUE_CODE = 'Ja existe outro parametro com o mesmo codigo.';
    public const DELETE_BLOCKED_BY_CONDITION = 'Nao e possivel excluir um parametro associado a condicoes.';
    public const DELETE_BLOCKED_BY_RESULT_FIELD = 'Nao e possivel excluir um parametro associado a campos de resultado.';
    public const DELETE_BLOCKED_BY_OUTCOME = 'Nao e possivel excluir um parametro associado a combinacoes de resultados.';
    public const DELETE_BLOCKED_BY_VALIDATION = 'Nao e possivel excluir um parametro associado a validacoes cruzadas.';
    public const DELETE_BLOCKED_BY_RULE = 'Nao e possivel excluir um parametro associado a regras.';
    public const DELETE_BLOCKED_BY_EVALUATION = 'Nao e possivel excluir um parametro associado ao historico de avaliacoes.';
    public const SUBSCRIBER_LOCAL_CODE_PREFIX_REQUIRED = 'Parametros criados diretamente no banco do assinante devem comecar com "_".';

    private function __construct()
    {
    }
}
