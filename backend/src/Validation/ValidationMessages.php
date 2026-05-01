<?php

declare(strict_types=1);

namespace App\Validation;

final class ValidationMessages
{
    public const FILTER_POSITIVE_INTEGER = 'O filtro %s precisa receber um inteiro positivo.';
    public const FILTER_BOOLEAN = 'O filtro %s precisa receber verdadeiro ou falso.';
    public const PARAMETER_NOT_FOUND = 'O parametro informado nao existe.';
    public const PARAMETER_REQUIRED_FOR_CONTEXT = 'Selecione um parametro valido para a %s.';

    private function __construct()
    {
    }
}
