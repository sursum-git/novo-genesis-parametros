<?php

declare(strict_types=1);

namespace App\Validation;

final class ValueValidationRuleMessages
{
    public const UNIQUE_CODE = 'Ja existe outra validacao com o mesmo codigo dentro do parametro.';
    public const INVALID_TARGET_TYPE = 'Tipo de alvo invalido para a validacao.';
    public const CONDITION_TARGET_REQUIRED = 'Selecione a condicao alvo da validacao.';
    public const CONDITION_TARGET_NO_RESULT_FIELD = 'Validacao de condicao nao pode ter campo de resultado como alvo.';
    public const RESULT_FIELD_TARGET_REQUIRED = 'Selecione o campo de resultado alvo da validacao.';
    public const RESULT_FIELD_TARGET_NO_CONDITION = 'Validacao de resultado nao pode ter condicao como alvo.';
    public const CONDITION_TARGET_SAME_PARAMETER = 'A condicao alvo deve pertencer ao mesmo parametro da validacao.';
    public const RESULT_FIELD_TARGET_SAME_PARAMETER = 'O campo de resultado alvo deve pertencer ao mesmo parametro da validacao.';
    public const CRITERIA_REQUIRED = 'Cadastre ao menos um criterio para a validacao.';
    public const ALLOWED_VALUES_REQUIRED = 'Cadastre ao menos um valor permitido para a validacao.';
    public const CRITERION_INVALID = 'O criterio %d da validacao esta invalido.';
    public const CRITERION_FIELD_REQUIRED = 'O criterio %d precisa informar um campo valido.';
    public const CRITERION_CONDITION_NOT_FOUND = 'O criterio %d referencia uma condicao inexistente no parametro selecionado.';
    public const CRITERION_RESULT_FIELD_NOT_FOUND = 'O criterio %d referencia um campo de resultado inexistente no parametro selecionado.';
    public const CRITERION_SOURCE_TYPE_INVALID = 'O criterio %d usa um tipo de origem invalido.';
    public const CRITERION_OPERATOR_INVALID = 'O criterio %d usa um operador invalido.';
    public const CRITERION_COMPARISON_VALUE_REQUIRED = 'O criterio %d precisa informar um valor de comparacao.';
    public const CROSS_VALUE_NOT_ALLOWED = 'O valor informado para "%s" nao e permitido pela validacao "%s".';
    public const CROSS_CRITERION_INVALID = 'O criterio %d da validacao "%s" esta invalido.';
    public const CROSS_CRITERION_FIELD_NOT_FOUND = 'O criterio %d da validacao "%s" referencia um campo inexistente.';
    public const CROSS_OPERATOR_INVALID = 'Operador invalido na validacao cruzada.';

    private function __construct()
    {
    }
}
