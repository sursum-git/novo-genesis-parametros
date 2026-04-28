<?php

declare(strict_types=1);

namespace App\Validation;

final class SynchronizationMessages
{
    public const SUBSCRIBER_PENDING_NOT_FOUND = 'Pendencia nao encontrada para o assinante informado.';
    public const POLICY_DELETE_HAS_PENDINGS = 'Nao e possivel excluir uma politica com pendencias de sincronizacao cadastradas.';
    public const PULL_REQUIRED_ARGUMENTS = 'Informe a URL da API central e o codigo do assinante.';
    public const PULL_INVALID_PENDING_RESPONSE = 'Resposta de pendencias invalida.';
    public const PULL_PENDING_WITHOUT_ID = 'Pendencia sem id.';
    public const PULL_PENDING_AWAITING_ACCEPTANCE = 'Pendencia aguardando aceite.';
    public const PULL_LOCAL_APPLY_NOT_EXECUTED = 'Aplicacao local nao executada.';
    public const PULL_LOCAL_APPLIED = 'Pendencia aplicada localmente.';
    public const SUBSCRIBER_REPORTED_ERROR = 'Erro informado pelo ambiente do assinante.';
    public const APPLIER_INVALID_PAYLOAD = 'Payload da pendencia invalido.';
    public const APPLIER_PARAMETER_WITHOUT_CODE = 'Payload de parametro sem codigo.';
    public const APPLIER_STRUCTURE_VERSION_WITHOUT_PARAMETER_OR_VERSION = 'Payload de versao estrutural sem parametro ou numero de versao.';
    public const APPLIER_PAYLOAD_WITHOUT_PARAMETER_CODE = 'Payload sem codigo do parametro.';
    public const APPLIER_RULE_WITHOUT_NAME = 'Payload de regra sem nome.';
    public const APPLIER_RULE_WITHOUT_OUTCOME_CODE = 'Payload de regra sem codigo do resultado.';
    public const APPLIER_UNSUPPORTED_SOURCE = 'Aplicacao local ainda nao implementada para "%s".';
    public const APPLIER_PARAMETER_NOT_FOUND = 'Parametro "%s" nao existe no ambiente do assinante.';
    public const APPLIER_CODE_REQUIRED = 'Payload de %s sem codigo.';
    public const APPLIER_STRUCTURE_VERSION_NOT_FOUND = 'Versao estrutural %d do parametro "%s" nao existe no ambiente do assinante.';
    public const APPLIER_REFERENCED_PARAMETER_NOT_FOUND = 'Parametro referenciado "%s" nao existe no ambiente do assinante.';
    public const APPLIER_DEPENDENT_CONDITION_NOT_FOUND = 'Condicao dependente "%s" nao existe no ambiente do assinante.';
    public const APPLIER_REGISTRATION_NOT_FOUND = 'Cadastro "%s" nao existe no ambiente do assinante.';
    public const APPLIER_OUTCOME_NOT_FOUND = 'Resultado "%s" nao existe no ambiente do assinante.';
    public const APPLIER_RESULT_FIELD_NOT_FOUND = 'Campo de resultado "%s" nao existe no ambiente do assinante.';
    public const APPLIER_CONDITION_NOT_FOUND = 'Condicao "%s" nao existe no ambiente do assinante.';
    public const PULL_PENDING_STATUS_SKIP = 'Status "%s" nao exige aplicacao local.';
    public const PULL_HTTP_ERROR = 'HTTP %d ao acessar %s.';

    private function __construct()
    {
    }
}
