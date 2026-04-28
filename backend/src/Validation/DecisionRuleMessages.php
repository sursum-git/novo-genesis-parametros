<?php

declare(strict_types=1);

namespace App\Validation;

final class DecisionRuleMessages
{
    public const NOT_FOUND = 'A regra informada nao foi encontrada.';
    public const FILTER_PARAMETER_REQUIRED = 'O filtro withoutConditionId exige o parameterId.';
    public const FILTER_PARAMETER_NOT_FOUND = 'O parametro informado para filtrar regras nao existe.';
    public const FILTER_CONDITION_NOT_IN_PARAMETER = 'A condicao usada no filtro nao pertence ao parametro informado.';
    public const EXPIRE_INVALID_DATE = 'Informe uma data e hora de vigencia final valida.';
    public const OUTCOME_REQUIRED = 'Selecione uma combinacao de resultados para a regra.';
    public const VALID_FROM_REQUIRED = 'Informe a data e hora de vigencia inicial da regra.';
    public const VALID_UNTIL_BEFORE_FROM = 'A data e hora de vigencia final nao pode ser menor que a vigencia inicial.';
    public const OUTCOME_SAME_PARAMETER = 'A combinacao de resultados informada nao pertence ao parametro selecionado.';
    public const PREVIOUS_NOT_ITSELF = 'A regra anterior nao pode ser a propria regra.';
    public const PREVIOUS_SAME_PARAMETER = 'A regra anterior deve pertencer ao mesmo parametro.';
    public const VERSION_GREATER_THAN_PREVIOUS = 'A nova versao da regra deve ser maior que a versao anterior.';
    public const STRUCTURE_VERSION_SAME_PARAMETER = 'A versao estrutural da regra deve pertencer ao mesmo parametro.';
    public const CONDITION_REQUIRED_WHEN_PARAMETER_HAS_CONDITIONS = 'Cadastre ao menos uma condicao dentro da regra.';
    public const CLAUSE_INVALID = 'A clausula %d da regra esta invalida.';
    public const CLAUSE_CONDITION_REQUIRED = 'A clausula %d precisa informar uma condicao valida.';
    public const CLAUSE_CONDITION_NOT_FOUND = 'A clausula %d referencia uma condicao inexistente no parametro selecionado.';
    public const CLAUSE_OPERATOR_INVALID = 'A clausula %d usa um operador invalido.';
    public const CLAUSE_COMPARISON_VALUE_REQUIRED = 'A clausula %d precisa informar um valor de comparacao.';
    public const CLAUSE_REFERENCED_RULE_INVALID = 'A clausula %d precisa apontar uma regra valida do parametro referenciado na condicao "%s".';
    public const DELETE_BLOCKED_BY_EVALUATION = 'Nao e possivel excluir uma regra associada ao historico de avaliacoes.';
    public const EXPIRE_VALID_FROM_REQUIRED = 'A regra precisa ter vigencia inicial antes do encerramento.';
    public const EXPIRE_ALREADY_HAS_VALID_UNTIL = 'Esta regra ja possui vigencia final definida.';
    public const EXPIRE_VALID_UNTIL_IN_PAST = 'A vigencia final da regra nao pode ser informada no passado.';

    private function __construct()
    {
    }
}
