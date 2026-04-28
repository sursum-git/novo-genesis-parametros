<?php

declare(strict_types=1);

namespace App\Validation;

final class SubscriberMessages
{
    public const UNIQUE_CODE = 'Ja existe outro assinante com o mesmo codigo.';
    public const NOT_FOUND = 'Assinante ativo nao encontrado.';
    public const DELETE_HAS_CONNECTIONS = 'Nao e possivel excluir um assinante com conexoes cadastradas.';
    public const DELETE_HAS_POLICIES = 'Nao e possivel excluir um assinante com politicas de sincronizacao cadastradas.';
    public const DELETE_HAS_PENDINGS = 'Nao e possivel excluir um assinante com pendencias de sincronizacao cadastradas.';

    private function __construct()
    {
    }
}
