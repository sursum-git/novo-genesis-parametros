# Assinantes e tenants

## Conceito

O sistema separa dois conceitos:

- `system_tenant`: cadastro do assinante/cliente, compatível com a tabela usada pelo modulo fiscal.
- `subscriber`: configuracao de sincronizacao do tenant dentro do motor de parametros.

O objetivo é permitir usar a tabela local `system_tenant` ou apontar futuramente para a tabela equivalente do modulo fiscal, sem duplicar regra de negocio de parametros.

## Tabela `system_tenant`

Campos implementados:

- `id`
- `name`
- `custom_code`
- `description`
- `segment_name`
- `database_name`
- `database_path`
- `si_status`
- `start_date`
- `end_date`
- `system_tenant_template_id`

API:

```http
GET /api/system_tenants
POST /api/system_tenants
PATCH /api/system_tenants/{id}
```

Consulta pela origem configurada:

```http
GET /api/tenant_provider/tenants
```

Esse endpoint e o recomendado para combos e consultas de selecao, porque respeita a configuracao de origem dos tenants.

## Tabela `subscriber`

`subscriber` continua existindo para manter os dados especificos de sincronizacao:

- codigo usado no pull de pendencias;
- status ativo/inativo;
- relacao com conexoes, politicas e pendencias;
- vinculo opcional com `system_tenant`.

Ao criar ou alterar um assinante pela API:

- se `systemTenant` for informado, o backend copia `customCode`, `name`, `description` e status do tenant para o subscriber;
- se `systemTenant` nao for informado, o backend cria ou reutiliza um `system_tenant` com `customCode = subscriber.code`;
- o vinculo fica gravado em `subscriber.system_tenant_id`.

## Cadastro pelo frontend

Na tela de assinantes:

1. Acesse `sincronizacao.html`.
2. Abra o card/link de `Assinantes`.
3. Clique em `Novo assinante` ou edite um registro.
4. No formulario, selecione um `Tenant existente` quando quiser reaproveitar um cadastro de `system_tenant`.
5. Se nao selecionar tenant, informe codigo e nome; o backend cria/vincula o tenant automaticamente.

## Origem dos tenants

A origem e controlada por `system_settings`:

```http
POST /api/system_settings
Content-Type: application/json

{
  "code": "TENANT_SOURCE_MODE",
  "name": "Origem dos tenants",
  "value": "local"
}
```

Valores previstos:

- `local`: usa a tabela local `system_tenant`.
- `fiscal_db`: le a tabela `system_tenant` diretamente no banco do modulo fiscal.
- `api`: consulta tenants por API externa.

Configuracoes para `fiscal_db`:

- `TENANT_FISCAL_DB_DSN`: DSN Doctrine DBAL do banco fiscal. Ex.: `postgresql://host:5432/fiscal`.
- `TENANT_FISCAL_DB_USER`: usuario opcional quando o DSN nao trouxer credencial.
- `TENANT_FISCAL_DB_PASSWORD`: senha opcional quando o DSN nao trouxer credencial.

Quando `TENANT_SOURCE_MODE=fiscal_db`, o endpoint `/api/tenant_provider/tenants` consulta o banco fiscal e retorna os registros da tabela `system_tenant`. Ao criar um `subscriber` usando um codigo existente no fiscal, o backend cria/atualiza o espelho local em `system_tenant` e copia os dados do fiscal para o assinante.

Configuracoes para `api`:

- `TENANT_API_LIST_URL`: URL completa para listar tenants. A resposta pode ser um array direto ou conter `member`, `items`, `data` ou `tenants`.
- `TENANT_API_FIND_URL`: URL opcional para buscar um tenant por codigo. Use `{customCode}` como marcador. Se ficar vazia, a busca por codigo usa a listagem.
- `TENANT_API_HEADERS`: JSON objeto opcional com cabecalhos HTTP, por exemplo `{ "Authorization": "Bearer token" }`.

Hoje os modos funcionais sao `local`, `fiscal_db` e `api`.

## Sincronizacao

As chamadas continuam usando `subscriberCode`.

Exemplo:

```http
GET /api/subscriber_sync/pending?subscriberCode=CLIENTE_001
```

O codigo deve corresponder a `subscriber.code`. Quando o assinante foi criado a partir de um tenant, esse codigo vem de `system_tenant.custom_code`.

## Massa demo

O comando abaixo cria/atualiza tenant, assinante, conexao, politica e pendencia demo:

```powershell
php bin/console app:seed-sync-demo
```

Por padrao:

- tenant/assinante: `CLIENTE_DEMO`
- grupo: `SYNC_DEMO`
- parametro: `PARAM_SYNC_DEMO`

## Proximos ajustes previstos

- Controlar migracao de assinantes existentes sem tenant vinculado.
- Criar pagina propria para diagnostico da origem externa configurada.
