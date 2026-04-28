<?php

declare(strict_types=1);

namespace App\Validation;

final class ConditionMessages
{
    public const UNIQUE_CODE = 'Ja existe outra condicao com o mesmo codigo dentro do parametro.';
    public const PARAMETER_REQUIRED = 'Selecione o parametro que sera referenciado por esta condicao.';
    public const PARAMETER_SOURCE_MANUAL = 'Condicoes do tipo parametro devem usar origem manual.';
    public const PARAMETER_NO_OPTION_LIST = 'Condicoes do tipo parametro nao podem usar lista reutilizavel.';
    public const PARAMETER_NO_DATA_SOURCE = 'Condicoes do tipo parametro nao podem usar fonte de dados.';
    public const PARAMETER_NO_MULTIPLE_VALUES = 'Condicoes do tipo parametro nao aceitam multiplos valores.';
    public const PARAMETER_NO_OPTIONS = 'Condicoes do tipo parametro nao aceitam opcoes manuais.';
    public const OPTION_SOURCE_LIST = 'Condicoes do tipo lista devem usar listas genericas.';
    public const OPTION_LIST_REQUIRED = 'Selecione a lista generica da condicao.';
    public const OPTION_NO_DATA_SOURCE = 'Condicoes do tipo lista nao podem usar fonte de dados.';
    public const OPTION_NO_OPTIONS = 'Condicoes do tipo lista nao aceitam opcoes manuais.';
    public const REFERENCED_PARAMETER_ONLY_FOR_PARAMETER_TYPE = 'A referencia de parametro so pode ser usada em condicoes do tipo parametro.';
    public const CANNOT_DEPEND_ON_ITSELF = 'A condicao nao pode depender dela mesma.';
    public const DEPENDENCY_SAME_PARAMETER = 'A condicao dependente deve pertencer ao mesmo parametro.';
    public const STRUCTURE_VERSION_SAME_PARAMETER = 'A versao estrutural da condicao deve pertencer ao mesmo parametro.';
    public const DELETE_BLOCKED_BY_RULE = 'Nao e possivel excluir uma condicao que ja esta em uso em regras.';
    public const DELETE_BLOCKED_BY_VALIDATION = 'Nao e possivel excluir uma condicao associada a validacoes cruzadas.';

    private function __construct()
    {
    }
}
