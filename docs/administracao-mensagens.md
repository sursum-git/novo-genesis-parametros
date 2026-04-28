# Administracao das mensagens de validacao

## Estrutura

As mensagens do backend ficam em `backend/src/Validation`.

A regra de organizacao é:

- mensagens especificas de uma entidade ficam na classe da entidade;
- mensagens de fluxo ficam na classe do fluxo;
- mensagens estruturais compartilhadas ficam em `ValidationMessages`.

Exemplos:

- `ConditionMessages`: validacoes da entidade `Condition`.
- `DecisionRuleMessages`: validacoes e filtros de regras.
- `OutcomeMessages`: validacoes de combinacoes de resultado.
- `SubscriberMessages`: mensagens do cadastro de assinantes.
- `SynchronizationMessages`: pull, pendencias e aplicacao local.
- `ValidationMessages`: mensagens gerais, como filtro inteiro positivo ou parametro obrigatorio em contexto generico.

## Como usar

Em entidades:

```php
use App\Validation\ConditionMessages;

#[UniqueEntity(fields: ['parameter', 'code'], message: ConditionMessages::UNIQUE_CODE)]
```

Em callbacks de validacao:

```php
$context->buildViolation(ConditionMessages::OPTION_LIST_REQUIRED)
    ->atPath('optionList')
    ->addViolation();
```

Em services:

```php
throw new BusinessRuleViolationException(DecisionRuleMessages::OUTCOME_REQUIRED);
```

Mensagens com parametros devem continuar como template:

```php
throw new BusinessRuleViolationException(sprintf(
    DecisionRuleMessages::CLAUSE_CONDITION_NOT_FOUND,
    $index + 1
));
```

## Quando criar uma nova classe

Crie uma nova classe em `backend/src/Validation` quando:

- surgir uma nova entidade com validacoes proprias;
- surgir um fluxo relevante, como sincronizacao, avaliacao ou copia;
- a mensagem nao pertencer claramente a uma entidade existente.

Padrao de nome:

```text
<EntidadeOuFluxo>Messages.php
```

Exemplos:

- `ParameterCopyMessages`
- `TenantConnectionMessages`
- `RuleLookupMessages`

## Quando usar `ValidationMessages`

Use `ValidationMessages` apenas para mensagens gerais do sistema, sem dono claro.

Exemplos aceitos:

- filtro numerico invalido;
- parametro estrutural obrigatorio em contexto generico;
- recurso base inexistente quando usado por varios fluxos.

Evite colocar ali mensagens de uma entidade especifica. Se a mensagem cita regra, condicao, resultado, assinante, lista, fonte de dados ou repositorio, ela deve ficar na classe especifica.

## Boas praticas

- Nao escrever mensagens literais diretamente em `throw`, `buildViolation` ou `UniqueEntity`.
- Usar constantes publicas para facilitar mapeamento futuro.
- Manter o texto em ASCII enquanto o projeto estiver nesse padrao.
- Preferir nomes de constantes estaveis, mesmo que o texto mude depois.
- Usar `sprintf` apenas no ponto de uso, mantendo a constante como template.

## Validacao apos alterar mensagens

Depois de alterar mensagens, execute:

```powershell
cd C:\projeto-kendo-ui\backend
C:\Users\tasil\php-8.4\php.exe vendor\bin\phpunit -c phpunit.dist.xml
```

Se houve alteracao no frontend ou no bundle:

```powershell
cd C:\projeto-kendo-ui
npm run build
npm run build:check
npm run test:frontend
```
