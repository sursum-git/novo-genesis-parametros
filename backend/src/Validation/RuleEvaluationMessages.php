<?php

declare(strict_types=1);

namespace App\Validation;

final class RuleEvaluationMessages
{
    public const PAYLOAD_INVALID = 'Payload de avaliacao invalido.';
    public const CONDITION_NOT_FOUND = 'Uma das condicoes informadas nao existe dentro do parametro selecionado.';
    public const REQUIRED_CONDITION_MISSING = 'A condicao obrigatoria "%s" nao foi informada.';
    public const NO_RULE_MATCH = 'Nenhuma regra ativa correspondeu aos valores informados.';
    public const RULE_MATCHED = 'A regra "%s" foi satisfeita e apontou a combinacao de resultados "%s".';
    public const CONDITION_OPERATOR_INVALID = 'Operador invalido para a condicao "%s".';
    public const FIELD_VALUE_INVALID = 'Valor invalido para o campo "%s".';
    public const REFERENCED_RULE_INVALID = 'O valor informado para a condicao "%s" precisa referenciar uma regra valida do parametro "%s".';
    public const DEPENDENT_CONDITION_REQUIRED = 'A condicao "%s" depende da condicao "%s". Informe primeiro o valor da condicao dependente.';
    public const DEPENDENT_VALUE_INVALID = 'O valor informado para a condicao "%s" nao pertence ao valor informado em "%s".';

    private function __construct()
    {
    }
}
