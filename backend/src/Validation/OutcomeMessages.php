<?php

declare(strict_types=1);

namespace App\Validation;

final class OutcomeMessages
{
    public const UNIQUE_CODE = 'Ja existe outra combinacao de resultados com o mesmo codigo dentro do parametro.';
    public const RESULT_FIELD_REQUIRED = 'Cadastre ao menos um campo de resultado na combinacao.';
    public const VALUE_INVALID = 'O valor %d da combinacao esta invalido.';
    public const VALUE_RESULT_FIELD_REQUIRED = 'O valor %d precisa informar um campo de resultado valido.';
    public const VALUE_RESULT_FIELD_NOT_FOUND = 'O valor %d referencia um campo de resultado inexistente no parametro selecionado.';
    public const VALUE_RESULT_FIELD_DUPLICATED = 'O campo de resultado %d foi informado mais de uma vez na combinacao.';
    public const RESULT_FIELD_LIST_ONLY = 'O campo de resultado "%s" aceita apenas lista de valores.';
    public const RESULT_FIELD_AT_LEAST_ONE_VALUE = 'O campo de resultado "%s" precisa receber ao menos um valor.';
    public const RESULT_FIELD_NO_MULTIPLE_VALUES = 'O campo de resultado "%s" nao aceita multiplos valores.';
    public const RESULT_FIELD_VALUE_REQUIRED = 'O campo de resultado "%s" precisa receber um valor.';
    public const REQUIRED_RESULT_FIELD_MISSING = 'A combinacao precisa informar o campo de resultado obrigatorio "%s".';
    public const DELETE_BLOCKED_BY_RULE = 'Nao e possivel excluir uma combinacao de resultados associada a regras.';
    public const DELETE_BLOCKED_BY_EVALUATION = 'Nao e possivel excluir uma combinacao de resultados associada ao historico de avaliacoes.';

    private function __construct()
    {
    }
}
