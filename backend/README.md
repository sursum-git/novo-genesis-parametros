# Backend Symfony + API Platform

Este diretorio agora contem um backend Symfony/API Platform bootstrapado para o motor de condicoes e resultados.

## PHP 8.4

O PHP 8.4 foi instalado em `C:\Users\tasil\php-8.4`.

Para garantir o uso imediato do 8.4 dentro do projeto, use estes wrappers:

1. `./php84.ps1 -v`
2. `./console-php84.ps1 about`
3. `./serve-php84.ps1`

## Troca do PHP padrao

Existem dois scripts:

- `C:\projeto-kendo-ui\scripts\switch-user-php84.ps1`
  - tenta priorizar o PHP 8.4 no PATH do usuario
  - nao exige elevacao
- `C:\projeto-kendo-ui\scripts\switch-system-php84.ps1`
  - troca o PATH da maquina
  - exige PowerShell aberto como administrador

Se depois do script por usuario o `php -v` ainda mostrar 8.2, isso significa que o PATH da maquina continua ganhando precedencia e voce precisa rodar o script administrativo.
