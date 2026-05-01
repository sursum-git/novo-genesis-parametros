# Sincronizacao de parametros por assinante

Este documento descreve o uso inicial dos recursos implementados para versionamento, cache de busca, auditoria da regra encontrada e sincronizacao por assinante.

## 1. Versionamento

### Regra

Regra nao deve ser alterada diretamente quando ja representa uma decisao rastreavel.

Use:

- `previousRule`: regra anterior.
- `ruleVersion`: numero da versao da regra.
- `changeReason`: motivo da nova versao.
- `validFrom` e `validUntil`: vigencia.
- `structureVersion`: versao estrutural do parametro usada na criacao da regra.

Ao criar uma nova regra apontando `previousRule`, o backend ajusta `ruleVersion` para ser maior que a versao anterior quando necessario.

### Estrutura do parametro

Use `/api/parameter_structure_versions` para registrar mudancas estruturais.

Exemplos de mudanca estrutural:

- nova condicao;
- novo campo de resultado;
- mudanca que substitua uma condicao ou campo ja usado.

Criar novas combinacoes de resultados nao exige nova versao estrutural se os campos de resultado continuam iguais.

## 2. Cache de busca da regra

O cache possui dois niveis de controle:

- global, pela configuracao `RULE_LOOKUP_CACHE_ENABLED`;
- por parametro, pelo campo `ruleLookupCacheEnabled`.

O cache so e usado quando os dois niveis estiverem habilitados.

Configuracao global:

```http
POST /api/system_settings
Content-Type: application/json

{
  "code": "RULE_LOOKUP_CACHE_ENABLED",
  "name": "Cache global de busca de regras",
  "value": "true"
}
```

Para desabilitar globalmente:

```http
PATCH /api/system_settings/{id}
Content-Type: application/merge-patch+json

{
  "value": "false"
}
```

Quando a configuracao global muda para `false`:

- o backend vence automaticamente todos os caches ativos;
- grava `expiration_reason = "cache global desabilitado"`;
- novas buscas deixam de ler e gravar cache em qualquer parametro.

Cada parametro tambem possui o campo:

```json
{
  "ruleLookupCacheEnabled": true
}
```

Quando `true`, o motor pode usar `rule_lookup_cache`.

Quando alterado para `false`:

- o backend vence automaticamente os caches ativos do parametro;
- grava `expiration_reason = "cache desabilitado no parametro"`;
- novas buscas deixam de ler e gravar cache para o parametro.

Uso via API:

```http
PATCH /api/parameters/{id}
Content-Type: application/merge-patch+json

{
  "ruleLookupCacheEnabled": false
}
```

## 3. Log de como a regra foi encontrada

A avaliacao continua sendo feita em:

```http
POST /api/decision_evaluations/resolve
```

Depois da avaliacao, os logs podem ser consultados em:

```http
GET /api/rule_lookup_audit_logs?parameterId=1&ruleId=10&limit=1
```

Campos principais:

- `lookupSource`: `cache`, `plpgsql` ou `sql_fallback`;
- `filterText`: filtro usado na busca;
- `details`: regra encontrada, prioridade, vigencia e ordem de selecao.

No frontend, apos uma avaliacao com regra encontrada, use o botao **Ver log da busca** no card do resultado.

## 4. Politica e pendencias de sincronizacao

Cadastre assinantes em:

```http
POST /api/subscribers
```

O assinante (`subscriber`) representa a configuracao de sincronizacao. Os dados cadastrais do cliente ficam em `system_tenant`.

Ao salvar um assinante:

- se `systemTenant` for informado, o assinante usa o tenant existente;
- se `systemTenant` nao for informado, o backend busca/cria um `system_tenant` pelo `code` do assinante;
- `subscriber.code` continua existindo para compatibilidade com APIs e comandos de sincronizacao.

Para carregar tenants respeitando a origem configurada, use:

```http
GET /api/tenant_provider/tenants
```

A origem e definida pela configuracao `TENANT_SOURCE_MODE`, com valores `local`, `fiscal_db` e `api`.

- `local`: consulta a tabela local `system_tenant`.
- `fiscal_db`: consulta a tabela `system_tenant` do banco fiscal usando `TENANT_FISCAL_DB_DSN`, `TENANT_FISCAL_DB_USER` e `TENANT_FISCAL_DB_PASSWORD`.
- `api`: consulta tenants por HTTP usando `TENANT_API_LIST_URL`, `TENANT_API_FIND_URL` e `TENANT_API_HEADERS`.

Cadastre politicas em:

```http
POST /api/synchronization_policies
```

Modos:

- `independent`: nao gera pendencia apos a carga inicial.
- `mandatory`: gera pendencia obrigatoria.
- `acceptance`: gera pendencia aguardando aceite.
- `optional`: gera pendencia aguardando aceite.
- `disabled`: nao sincroniza.

A politica pode ser geral ou especifica por:

- tabela;
- assinante;
- grupo de parametro;
- tipo de parametro;
- parametro.

A politica mais especifica prevalece.

Para criar uma massa minima idempotente no banco real:

```powershell
php bin/console app:seed-sync-demo
```

Esse comando cria/atualiza:

- assinante `CLIENTE_DEMO`;
- conexao API demo;
- grupo `SYNC_DEMO`;
- parametro `PARAM_SYNC_DEMO`;
- politica de sincronizacao por aceite;
- pendencia inicial de parametro.

## 5. Consulta pelo ambiente do assinante

O primeiro passo da sincronizacao remota deve partir do ambiente do assinante.

Consultar pendencias:

```http
GET /api/subscriber_sync/pending?subscriberCode=CLIENTE_001
```

Aceitar:

```http
POST /api/subscriber_sync/pending/{id}/accept
Content-Type: application/json

{
  "subscriberCode": "CLIENTE_001"
}
```

Rejeitar:

```http
POST /api/subscriber_sync/pending/{id}/reject
Content-Type: application/json

{
  "subscriberCode": "CLIENTE_001",
  "message": "Nao quero atualizar este parametro agora."
}
```

Informar aplicado:

```http
POST /api/subscriber_sync/pending/{id}/applied
Content-Type: application/json

{
  "subscriberCode": "CLIENTE_001"
}
```

Informar erro:

```http
POST /api/subscriber_sync/pending/{id}/error
Content-Type: application/json

{
  "subscriberCode": "CLIENTE_001",
  "message": "Falha ao aplicar no banco local."
}
```

## 6. Aplicacao local inicial

O ambiente do assinante pode aplicar localmente uma pendencia recebida:

```http
POST /api/subscriber_sync/apply-local
Content-Type: application/json

{
  "id": 1,
  "sourceObjectType": "parameter",
  "operation": "create",
  "payload": {
    "code": "PARAM_ICMS",
    "name": "Parametro ICMS",
    "parameterType": "fiscal",
    "ruleLookupCacheEnabled": true
  }
}
```

Neste momento o aplicador local suporta:

- `parameter`;
- `parameter_structure_version`.
- `condition`;
- `result_field`;
- `outcome`;
- `decision_rule`.

A aplicacao local usa codigos funcionais para resolver dependencias, porque os IDs do banco central nao precisam ser iguais aos IDs do banco do assinante.

Exemplos de campos esperados em payloads dependentes:

- `condition`: `parameterCode`, `code`, `fieldType`, `sourceType`, `structureVersionNumber`.
- `result_field`: `parameterCode`, `code`, `fieldType`, `sourceType`, `structureVersionNumber`.
- `outcome`: `parameterCode`, `code`, `resultValuesByCode`.
- `decision_rule`: `parameterCode`, `outcomeCode`, `clausesByCode`, `structureVersionNumber`.

Para `value_validation_rule`, a pendencia ainda pode ser transportada e controlada, mas a aplicacao local completa ainda precisa ser implementada.

## 7. Programa do assinante para puxar e aplicar

No ambiente do assinante, execute:

```powershell
php bin/console app:subscriber-sync:pull http://127.0.0.1:8090/api CLIENTE_001
```

Para aceitar automaticamente pendencias que exigem aceite:

```powershell
php bin/console app:subscriber-sync:pull http://127.0.0.1:8090/api CLIENTE_001 --auto-accept
```

O comando faz o fluxo completo:

- consulta `/api/subscriber_sync/pending`;
- aplica localmente no banco do assinante;
- informa `/applied` ao centralizador quando der certo;
- informa `/error` ao centralizador quando falhar.

## 8. Fluxo recomendado

1. Centralizador cadastra assinante.
2. Centralizador cadastra politica de sincronizacao.
3. Alteracoes em parametros/regras geram pendencias.
4. Ambiente do assinante chama `/api/subscriber_sync/pending`.
5. Se exigir aceite, assinante chama `/accept` ou `/reject`.
6. Assinante aplica localmente a pendencia.
7. Assinante informa `/applied` ou `/error` ao centralizador.

## 9. Parametros locais do assinante

Para evitar colisao entre parametros enviados pelo centralizador e parametros criados diretamente no banco do assinante, configure o ambiente do assinante com:

```http
POST /api/system_settings
Content-Type: application/json

{
  "code": "PARAMETER_DATABASE_ROLE",
  "name": "Papel do banco de parametros",
  "value": "subscriber",
  "description": "Exige que parametros locais do assinante comecem com _."
}
```

Com `PARAMETER_DATABASE_ROLE=subscriber`, qualquer parametro criado manualmente via API deve ter `code` iniciado por `_`, por exemplo `_ICMS_CLIENTE`. Parametros recebidos por sincronizacao continuam podendo manter o codigo original do centralizador, porque a aplicacao de pendencias grava diretamente os objetos sincronizados.

Enquanto o modulo core de autenticacao/permissoes nao estiver integrado, existe um mock temporario para suporte. Chamadas com o header abaixo podem criar parametros sem `_` mesmo no banco do assinante:

```http
X-Mock-User: tadeu.parreiras
```

Depois da integracao com o core, esse mock deve ser substituido por uma permissao real do usuario autenticado.
