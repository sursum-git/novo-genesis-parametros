# Visao geral da solucao

## Objetivo

Este MVP foi estruturado para um sistema de decisao configuravel com quatro etapas:

1. Cadastro das **condicoes** que serao preenchidas na avaliacao.
2. Cadastro dos **resultados** possiveis.
3. Montagem das **regras**, relacionando condicoes a um resultado.
4. **Avaliacao** de um caso, informando os valores das condicoes para descobrir o resultado aplicavel.

## Modelagem adotada

- **Condition**
  - Define o campo que aparece no formulario de avaliacao.
  - Ex.: idade, renda, perfil de risco, possui garantia.
- **Outcome**
  - Representa o resultado final que sera retornado.
  - Ex.: aprovado, analise manual, reprovado.
- **DecisionRule**
  - Define uma prioridade, um resultado e um conjunto de clausulas.
  - Cada clausula aponta para uma condicao e aplica um operador.
- **DecisionEvaluation**
  - Registra os valores informados, a regra encontrada e o resultado final.

## Contrato entre frontend e backend

O frontend foi preparado para trabalhar em dois modos:

- **Mock local**: padrao, usando `localStorage`.
- **API real**: habilitado com `?api=1&baseUrl=http://localhost:8000/api`.

Recursos esperados:

- `GET|POST|PATCH|DELETE /api/conditions`
- `GET|POST|PATCH|DELETE /api/outcomes`
- `GET|POST|PATCH|DELETE /api/decision_rules`
- `GET /api/decision_evaluations`
- `POST /api/decision_evaluations/resolve`

Payload de avaliacao:

```json
{
  "values": [
    { "conditionId": 1, "value": 24 },
    { "conditionId": 2, "value": true },
    { "conditionId": 3, "value": 6400 }
  ]
}
```

## Regra de processamento

- Apenas regras **ativas** participam da avaliacao.
- Regras sao ordenadas por **prioridade decrescente**.
- A primeira regra que satisfizer todas as clausulas aponta o resultado.
- Se nenhuma regra casar, a avaliacao retorna sem resultado aplicavel.

## Estrutura entregue

- `frontend/`
  - Interface Kendo UI para condicoes, resultados, regras e avaliacao.
- `backend/`
  - Esqueleto do dominio Symfony/API Platform com entidades, DTO e servico de resolucao.

## Como evoluir

- Adicionar autenticacao e perfis de acesso.
- Criar testes automatizados para o motor de regras.
- Implementar versionamento de regras.
- Adicionar auditoria completa das alteracoes de cadastro.
