const RUNTIME_MODE_STORAGE_KEY = "decision-engine-runtime-mode";
const API_BASE_URL_STORAGE_KEY = "decision-engine-api-base-url";
const ACTIVE_PARAMETER_STORAGE_KEY = "decision-engine-active-parameter-id";
const SHOW_DEACTIVATED_PARAMETERS_STORAGE_KEY = "decision-engine-show-deactivated-parameters";
const MOCK_CURRENT_USER_STORAGE_KEY = "decision-engine-mock-current-user";
const MOCK_CURRENT_SUBSCRIBER_STORAGE_KEY = "decision-engine-mock-current-subscriber";
const MOCK_STORE_STORAGE_KEY = "decision-engine-mock-store-v2";
const RULE_LOOKUP_CACHE_SETTING_CODE = "RULE_LOOKUP_CACHE_ENABLED";
const TENANT_SOURCE_MODE_SETTING_CODE = "TENANT_SOURCE_MODE";
const TENANT_FISCAL_DB_DSN_SETTING_CODE = "TENANT_FISCAL_DB_DSN";
const TENANT_FISCAL_DB_USER_SETTING_CODE = "TENANT_FISCAL_DB_USER";
const TENANT_FISCAL_DB_PASSWORD_SETTING_CODE = "TENANT_FISCAL_DB_PASSWORD";
const TENANT_API_LIST_URL_SETTING_CODE = "TENANT_API_LIST_URL";
const TENANT_API_FIND_URL_SETTING_CODE = "TENANT_API_FIND_URL";
const TENANT_API_HEADERS_SETTING_CODE = "TENANT_API_HEADERS";
const PARAMETER_CHILD_CATALOGS = [
    { value: "conditions", label: "Condicoes", path: "condicoes.html" },
    { value: "result-fields", label: "Campos de resultado", path: "campos-resultado.html" },
    { value: "outcomes", label: "Combinacoes", path: "resultados.html" },
    { value: "validation-rules", label: "Validacoes", path: "validacoes.html" },
    { value: "rules", label: "Regras", path: "regras.html" },
    { value: "evaluation", label: "Avaliacao", path: "avaliacao.html" },
    { value: "integration", label: "Integracao", path: "integracao.html" },
];
const MOCK_USER_OPTIONS = [
    { value: "tadeu.parreiras", label: "tadeu.parreiras" },
];
const runtimeConfig = (() => {
    const params = new URLSearchParams(window.location.search);
    const requestedMode = params.get("api");
    const requestedBaseUrl = params.get("baseUrl");
    let storedMode = null;
    let storedBaseUrl = null;

    try {
        storedMode = window.localStorage.getItem(RUNTIME_MODE_STORAGE_KEY);
        storedBaseUrl = window.localStorage.getItem(API_BASE_URL_STORAGE_KEY);
    } catch (error) {
        console.warn(error);
    }

    const mode = requestedMode === "0"
        ? "mock"
        : requestedMode === "1"
            ? "api"
            : storedMode === "mock"
                ? "mock"
                : "api";
    const apiBaseUrl = requestedBaseUrl || storedBaseUrl || "http://127.0.0.1:8090/api";

    try {
        window.localStorage.setItem(RUNTIME_MODE_STORAGE_KEY, mode);
        window.localStorage.setItem(API_BASE_URL_STORAGE_KEY, apiBaseUrl);
    } catch (error) {
        console.warn(error);
    }

    return { mode, apiBaseUrl };
})();

const FIELD_TYPES = [
    { value: "text", label: "Texto" },
    { value: "number", label: "Numero" },
    { value: "boolean", label: "Booleano" },
    { value: "date", label: "Data" },
    { value: "option", label: "Lista" },
    { value: "parameter", label: "Parametro" },
];
const RESULT_FIELD_TYPES = FIELD_TYPES.filter((item) => item.value !== "parameter");

const SOURCE_TYPES = [
    { value: "manual", label: "Manual" },
    { value: "list", label: "Listas genericas" },
    { value: "data_source", label: "Fonte de dados" },
];

const REPOSITORY_TYPES = [
    { value: "db", label: "Repositorio BD" },
    { value: "api", label: "Repositorio API" },
];

const VALIDATION_FIELD_TYPES = [
    { value: "condition", label: "Condicao" },
    { value: "result", label: "Resultado" },
];

const DB_DRIVERS = [
    { value: "pdo_mysql", label: "MySQL" },
    { value: "pdo_pgsql", label: "PostgreSQL" },
    { value: "pdo_sqlsrv", label: "SQL Server" },
    { value: "pdo_sqlite", label: "SQLite" },
];

const API_AUTH_TYPES = [
    { value: "none", label: "Sem autenticacao" },
    { value: "basic", label: "Basic Auth" },
    { value: "bearer", label: "Bearer Token" },
];

const SUBSCRIBER_CONNECTION_TYPES = [
    { value: "database", label: "Banco de dados" },
    { value: "api", label: "API" },
];

const TENANT_SOURCE_MODES = [
    { value: "local", label: "Tabela local system_tenant" },
    { value: "fiscal_db", label: "Banco do modulo fiscal" },
    { value: "api", label: "API externa" },
];

const SYNC_POLICY_MODES = [
    { value: "independent", label: "Independente" },
    { value: "mandatory", label: "Obrigatoria" },
    { value: "acceptance", label: "Com aceite" },
    { value: "optional", label: "Opcional" },
    { value: "disabled", label: "Desabilitada" },
];

const SYNC_TARGET_TABLES = [
    { value: "parameter", label: "Parametro" },
    { value: "parameter_structure_version", label: "Versao estrutural" },
    { value: "condition", label: "Condicao" },
    { value: "result_field", label: "Campo de resultado" },
    { value: "outcome", label: "Resultado" },
    { value: "value_validation_rule", label: "Validacao" },
    { value: "decision_rule", label: "Regra" },
];

const SYNC_PENDING_STATUSES = [
    { value: "pending", label: "Pendente" },
    { value: "awaiting_acceptance", label: "Aguardando aceite" },
    { value: "accepted", label: "Aceita" },
    { value: "rejected", label: "Rejeitada" },
    { value: "applied", label: "Aplicada" },
    { value: "error", label: "Erro" },
    { value: "canceled", label: "Cancelada" },
];

const SYNC_PENDING_OPERATIONS = [
    { value: "create", label: "Criar" },
    { value: "update", label: "Atualizar" },
    { value: "delete", label: "Excluir" },
    { value: "expire", label: "Vencer" },
];

const OPERATORS = [
    { value: "equals", label: "Igual a" },
    { value: "not_equals", label: "Diferente de" },
    { value: "greater_than", label: "Maior que" },
    { value: "greater_or_equal", label: "Maior ou igual" },
    { value: "less_than", label: "Menor que" },
    { value: "less_or_equal", label: "Menor ou igual" },
    { value: "contains", label: "Contem" },
    { value: "in_set", label: "Contido em lista" },
    { value: "is_true", label: "Eh verdadeiro" },
    { value: "is_false", label: "Eh falso" },
];

function getOperatorsForField(field) {
    if (field && field.fieldType === "parameter") {
        return OPERATORS.filter((item) => item.value === "equals" || item.value === "not_equals");
    }

    return OPERATORS;
}

function detectPageMode() {
    const page = document.body ? document.body.getAttribute("data-page") : null;
    return page || ($("#parameterSelector").length ? "parameter" : "home");
}

function getCurrentPageMode() {
    const detectedPage = detectPageMode();
    if (detectedPage) {
        return detectedPage;
    }

    return state && state.page ? state.page : "home";
}

function getCurrentPagePath() {
    if (typeof window === "undefined" || !window.location) {
        return "";
    }

    return String(window.location.pathname || "").toLowerCase();
}

function isParameterCatalogPage(pageMode = getCurrentPageMode(), pagePath = getCurrentPagePath()) {
    return ["parameter", "parameter-form", "parameter-group", "parameter-group-form"].includes(pageMode)
        || pagePath.endsWith("/parametros.html")
        || pagePath.endsWith("/parametro-form.html")
        || pagePath.endsWith("/grupos-parametros.html")
        || pagePath.endsWith("/grupo-parametro-form.html");
}

function readStoredBoolean(key, fallbackValue) {
    try {
        const storedValue = window.localStorage.getItem(key);
        if (storedValue == null) {
            return Boolean(fallbackValue);
        }

        return storedValue === "1";
    } catch (error) {
        console.warn(error);
        return Boolean(fallbackValue);
    }
}

const state = {
    api: null,
    notification: null,
    tabStrip: null,
    page: detectPageMode(),
    currentParameterId: null,
    parameterFilters: { showDeactivated: readStoredBoolean(SHOW_DEACTIVATED_PARAMETERS_STORAGE_KEY, false) },
    ruleFilters: { genericConditionId: null, searchTerm: "" },
    lastEvaluation: null,
    evaluationWidgets: new Map(),
    grids: {},
    dataSources: {},
    windows: {},
    resources: {
        parameterGroups: [],
        parameters: [],
        conditions: [],
        resultFields: [],
        outcomes: [],
        validationRules: [],
        rules: [],
        evaluations: [],
        optionLists: [],
        optionListItems: [],
        databaseRepositories: [],
        apiRepositories: [],
        dataSources: [],
        systemSettings: [],
        systemTenants: [],
        subscribers: [],
        subscriberConnections: [],
        synchronizationPolicies: [],
        synchronizationPendings: [],
    },
    genericEditorContext: null,
    generalCrudFormContext: null,
    outcomeEditorContext: { editingId: null, widgets: [] },
    validationRuleEditorContext: { editingId: null, rows: [] },
    ruleEditorContext: { editingId: null },
    listItemsContext: { listId: null },
    parameterCopyContext: null,
    ruleLookupContext: null,
    crudForms: {},
    globalLoadingDepth: 0,
    remoteGridSignatures: {},
};

const CRUD_FORM_PAGES = {
    subscriber: {
        page: "subscriber-form",
        formSelector: "#subscriberForm",
        listPath: "assinantes.html",
        titleSelector: "#subscriberFormTitle",
        headingSelector: "#subscriberFormHeading",
        modeMessageSelector: "#subscriberFormModeMessage",
        includeButton: "#includeSubscriberFormButton",
        editButton: "#editSubscriberFormButton",
        deleteButton: "#deleteSubscriberFormButton",
        helpButton: "#helpSubscriberFormButton",
        confirmButton: "#confirmSubscriberFormButton",
        cancelButton: "#cancelSubscriberFormButton",
        deleteApiMethod: "deleteSubscriber",
        deleteLabel: "assinante",
        helpText: "Assinantes representam os clientes que recebem parametros. Selecione um tenant existente ou informe codigo e nome para criar/vincular automaticamente.",
    },
    subscriberConnection: {
        page: "subscriber-connection-form",
        formSelector: "#subscriberConnectionForm",
        listPath: "conexoes-assinantes.html",
        titleSelector: "#subscriberConnectionFormTitle",
        headingSelector: "#subscriberConnectionFormHeading",
        modeMessageSelector: "#subscriberConnectionFormModeMessage",
        includeButton: "#includeSubscriberConnectionFormButton",
        editButton: "#editSubscriberConnectionFormButton",
        deleteButton: "#deleteSubscriberConnectionFormButton",
        helpButton: "#helpSubscriberConnectionFormButton",
        confirmButton: "#confirmSubscriberConnectionFormButton",
        cancelButton: "#cancelSubscriberConnectionFormButton",
        deleteApiMethod: "deleteSubscriberConnection",
        deleteLabel: "conexao do assinante",
        helpText: "Conexoes indicam onde o ambiente do assinante sera alcançado, por banco de dados ou API.",
    },
    synchronizationPolicy: {
        page: "sync-policy-form",
        formSelector: "#synchronizationPolicyForm",
        listPath: "politicas-sincronizacao.html",
        titleSelector: "#synchronizationPolicyFormTitle",
        headingSelector: "#synchronizationPolicyFormHeading",
        modeMessageSelector: "#synchronizationPolicyFormModeMessage",
        includeButton: "#includeSynchronizationPolicyFormButton",
        editButton: "#editSynchronizationPolicyFormButton",
        deleteButton: "#deleteSynchronizationPolicyFormButton",
        helpButton: "#helpSynchronizationPolicyFormButton",
        confirmButton: "#confirmSynchronizationPolicyFormButton",
        cancelButton: "#cancelSynchronizationPolicyFormButton",
        deleteApiMethod: "deleteSynchronizationPolicy",
        deleteLabel: "politica de sincronizacao",
        helpText: "Politicas definem quando uma alteracao deve gerar pendencia para assinantes, incluindo obrigatoriedade, aceite e vigencia.",
    },
    synchronizationPending: {
        page: "sync-pending-form",
        formSelector: "#synchronizationPendingForm",
        listPath: "pendencias-sincronizacao.html",
        titleSelector: "#synchronizationPendingFormTitle",
        headingSelector: "#synchronizationPendingFormHeading",
        modeMessageSelector: "#synchronizationPendingFormModeMessage",
        includeButton: "#includeSynchronizationPendingFormButton",
        editButton: "#editSynchronizationPendingFormButton",
        deleteButton: "#deleteSynchronizationPendingFormButton",
        helpButton: "#helpSynchronizationPendingFormButton",
        confirmButton: "#confirmSynchronizationPendingFormButton",
        cancelButton: "#cancelSynchronizationPendingFormButton",
        deleteApiMethod: "deleteSynchronizationPending",
        deleteLabel: "pendencia de sincronizacao",
        helpText: "Pendencias controlam o que precisa ser aceito, aplicado ou registrado como erro no ambiente do assinante.",
    },
};

const GENERAL_CRUD_PAGES = {
    parameter: {
        listPage: "parameter",
        formPage: "parameter-form",
        listPath: "parametros.html",
        formPath: "parametro-form.html",
        gridId: "parametersGrid",
        resourceKey: "parameters",
        singularLabel: "parametro",
        pluralTitle: "Parametros",
        helpText: "Parametros isolam condicoes, resultados, regras, avaliacao e integracao por contexto.",
        fields: () => parameterFields(),
        initialValue: (item) => item || { code: "", name: "", parameterType: "", parameterGroupId: null, ruleLookupCacheEnabled: true, deactivationDate: null, description: "" },
        save: (item, values) => saveParameterFromValues(item, values),
        remove: (item) => deleteParameter(item),
    },
    parameterGroup: {
        listPage: "parameter-group",
        formPage: "parameter-group-form",
        listPath: "grupos-parametros.html",
        formPath: "grupo-parametro-form.html",
        gridId: "parameterGroupsGrid",
        resourceKey: "parameterGroups",
        singularLabel: "grupo de parametros",
        pluralTitle: "Grupos de parametros",
        helpText: "Grupos organizam os parametros no combo de selecao e no assistente de copia.",
        fields: () => parameterGroupFields(),
        initialValue: (item) => item || { code: "", name: "", description: "" },
        save: (item, values) => saveParameterGroupFromValues(item, values),
        remove: (item) => deleteParameterGroup(item),
    },
    optionList: {
        listPage: "option-list",
        formPage: "option-list-form",
        listPath: "listas.html",
        formPath: "lista-form.html",
        gridId: "optionListsGrid",
        resourceKey: "optionLists",
        singularLabel: "lista reutilizavel",
        pluralTitle: "Listas reutilizaveis",
        helpText: "Listas sao globais e podem ser reutilizadas por condicoes e campos de resultado.",
        fields: () => optionListFields(),
        initialValue: (item) => item || { code: "", name: "", description: "" },
        save: (item, values) => saveOptionListFromValues(item, values),
        remove: (item) => deleteOptionList(item),
    },
    optionListItem: {
        listPage: "option-list-item",
        formPage: "option-list-item-form",
        listPath: "itens-lista.html",
        formPath: "item-lista-form.html",
        gridId: "optionListItemsGrid",
        resourceKey: "optionListItems",
        singularLabel: "item da lista",
        pluralTitle: "Itens da lista",
        helpText: "Itens pertencem a uma lista reutilizavel. Use valor pai para dependencias entre combos.",
        fields: () => optionListItemFields(),
        initialValue: (item) => item || { code: "", label: "", value: "", parentValue: "", sortOrder: 0, active: true },
        save: (item, values) => saveOptionListItemFromValues(item, values),
        remove: (item) => deleteOptionListItem(item),
        filterItems: (items) => items.filter((item) => Number(item.optionListId) === Number(getPageOptionListId())),
    },
    databaseRepository: {
        listPage: "database-repository",
        formPage: "database-repository-form",
        listPath: "repositorios-bd.html",
        formPath: "repositorio-bd-form.html",
        gridId: "databaseRepositoriesGrid",
        resourceKey: "databaseRepositories",
        singularLabel: "repositorio BD",
        pluralTitle: "Repositorios BD",
        helpText: "Repositorios BD guardam os dados de conexao usados por fontes de dados.",
        fields: () => databaseRepositoryFields(),
        initialValue: (item) => item || { code: "", name: "", description: "", driver: "pdo_mysql", host: "localhost", port: null, databaseName: "", schemaName: "", username: "", password: "" },
        save: (item, values) => saveDatabaseRepositoryFromValues(item, values),
        remove: (item) => deleteDatabaseRepository(item),
    },
    apiRepository: {
        listPage: "api-repository",
        formPage: "api-repository-form",
        listPath: "repositorios-api.html",
        formPath: "repositorio-api-form.html",
        gridId: "apiRepositoriesGrid",
        resourceKey: "apiRepositories",
        singularLabel: "repositorio API",
        pluralTitle: "Repositorios API",
        helpText: "Repositorios API guardam base URL, autenticacao e cabecalhos reutilizaveis.",
        fields: () => apiRepositoryFields(),
        initialValue: (item) => item || { code: "", name: "", description: "", baseUrl: "", authType: "none", username: "", password: "", token: "", headersText: "" },
        save: (item, values) => saveApiRepositoryFromValues(item, values),
        remove: (item) => deleteApiRepository(item),
    },
    dataSource: {
        listPage: "data-source",
        formPage: "data-source-form",
        listPath: "fontes-dados.html",
        formPath: "fonte-dados-form.html",
        gridId: "dataSourcesGrid",
        resourceKey: "dataSources",
        singularLabel: "fonte de dados",
        pluralTitle: "Fontes de dados",
        helpText: "Fontes de dados apontam para repositorios BD/API e alimentam combos dinamicos.",
        fields: () => dataSourceFields(),
        initialValue: (item) => item || { code: "", name: "", description: "", repositoryType: "db", databaseRepositoryId: null, apiRepositoryId: null, sqlQuery: "", rootTag: "", labelTag: "", valueTag: "", extraTagsText: "" },
        save: (item, values) => saveDataSourceFromValues(item, values),
        remove: (item) => deleteDataSource(item),
    },
    condition: {
        listPage: "condition",
        formPage: "condition-form",
        listPath: "condicoes.html",
        formPath: "condicao-form.html",
        gridId: "conditionsGrid",
        resourceKey: "conditions",
        singularLabel: "condicao",
        pluralTitle: "Condicoes",
        helpText: "Condicoes definem os campos de entrada do parametro ativo.",
        fields: (item) => buildFieldDefinitionDescriptors("condicao", {
            fieldTypes: FIELD_TYPES,
            includeWeight: true,
            includeMultipleValues: true,
            includeDependencies: true,
            editingId: item ? item.id : null,
            requiredLabel: "Preenchimento obrigatorio",
            forceOptionSourceList: true,
        }),
        initialValue: (item) => item || defaultFieldDefinition(),
        save: (item, values) => saveConditionFromValues(item, values),
        remove: (item) => deleteCondition(item),
        filterItems: (items) => items.filter((item) => Number(item.parameterId) === Number(state.currentParameterId)),
    },
    resultField: {
        listPage: "result-field",
        formPage: "result-field-form",
        listPath: "campos-resultado.html",
        formPath: "campo-resultado-form.html",
        gridId: "resultFieldsGrid",
        resourceKey: "resultFields",
        singularLabel: "campo de resultado",
        pluralTitle: "Campos de resultado",
        helpText: "Campos de resultado definem os valores de saida do parametro ativo.",
        fields: () => buildFieldDefinitionDescriptors("campo de resultado", { fieldTypes: RESULT_FIELD_TYPES, includeMultipleValues: true }),
        initialValue: (item) => item || defaultFieldDefinition(),
        save: (item, values) => saveResultFieldFromValues(item, values),
        remove: (item) => deleteResultField(item),
        filterItems: (items) => items.filter((item) => Number(item.parameterId) === Number(state.currentParameterId)),
    },
};

$(async function bootstrap() {
    try {
        state.page = getCurrentPageMode();
        ensureGlobalLoadingOverlay();
        state.api = runtimeConfig.mode === "api" ? createRestApi(runtimeConfig.apiBaseUrl) : createMockApi();

        initNotification();
        initStaticContent();
        initWidgets();
        initWindows();
        initGrids();
        state.tabStrip = initWorkspaceTabs();
        syncAppLinks();

        await withGlobalPageLoading("Carregando dados da tela. Aguarde.", () => refreshAllData());
        restoreSavedParameterSelection();
        renderApplication();
        initializeGeneralCrudFormPages();
        initializeOutcomeFormPage();
        initializeValidationRuleFormPage();
        initializeRuleFormPage();
        applyInitialTabRoute();
        applyInitialHomeRoute();

        notify("Interface carregada com sucesso.", "success");
    } catch (error) {
        handleError(error);
    }
});

function initNotification() {
    $("#notification").kendoNotification({
        stacking: "down",
        autoHideAfter: 3600,
        button: true,
        position: { pinned: true, top: 24, right: 24 },
    });

    state.notification = $("#notification").data("kendoNotification");
}

function initStaticContent() {
    $("#runtimeModeBadge").text(runtimeConfig.mode === "api" ? "API real" : "Mock local");
    $("#integrationModeTitle").text(
        runtimeConfig.mode === "api"
            ? "Frontend conectado a recursos HTTP do API Platform."
            : "Frontend operando com dados em localStorage."
    );
    $("#integrationModeBody").text(
        runtimeConfig.mode === "api"
            ? "As alteracoes sao persistidas na API. Para voltar ao mock local, abra a pagina com ?api=0."
            : "Use este modo para explorar a interface sem depender do backend. Para voltar a API real, abra a pagina com ?api=1."
    );
    $("#apiBaseUrlValue").text(runtimeConfig.apiBaseUrl);
}

function syncAppLinks() {
    $('[data-app-link="home"]').each((_, element) => {
        const hash = element.getAttribute("data-app-hash") || "";
        element.setAttribute("href", buildPageUrl("index.html", hash));
    });
    $('[data-app-link="parameter-groups"]').each((_, element) => {
        element.setAttribute("href", buildPageUrl("grupos-parametros.html"));
    });
    $('[data-app-link="option-lists"]').each((_, element) => {
        element.setAttribute("href", buildPageUrl("listas.html"));
    });
    $('[data-app-link="database-repositories"]').each((_, element) => {
        element.setAttribute("href", buildPageUrl("repositorios-bd.html"));
    });
    $('[data-app-link="api-repositories"]').each((_, element) => {
        element.setAttribute("href", buildPageUrl("repositorios-api.html"));
    });
    $('[data-app-link="data-sources"]').each((_, element) => {
        element.setAttribute("href", buildPageUrl("fontes-dados.html"));
    });
    $('[data-app-link="parameters"]').each((_, element) => {
        element.setAttribute("href", buildPageUrl("parametros.html"));
    });
    $('[data-app-link="conditions"]').each((_, element) => {
        element.setAttribute("href", buildPageUrl("condicoes.html"));
    });
    $('[data-app-link="result-fields"]').each((_, element) => {
        element.setAttribute("href", buildPageUrl("campos-resultado.html"));
    });
    $('[data-app-link="outcomes"]').each((_, element) => {
        element.setAttribute("href", buildPageUrl("resultados.html"));
    });
    $('[data-app-link="validation-rules"]').each((_, element) => {
        element.setAttribute("href", buildPageUrl("validacoes.html"));
    });
    $('[data-app-link="rules"]').each((_, element) => {
        element.setAttribute("href", buildPageUrl("regras.html"));
    });
    $('[data-app-link="evaluation"]').each((_, element) => {
        element.setAttribute("href", buildPageUrl("avaliacao.html"));
    });
    $('[data-app-link="integration"]').each((_, element) => {
        element.setAttribute("href", buildPageUrl("integracao.html"));
    });
    $('[data-app-link="parameters-integracao"]').each((_, element) => {
        element.setAttribute("href", buildPageUrl("integracao.html"));
    });
    $('[data-app-link="sync"]').each((_, element) => {
        element.setAttribute("href", buildPageUrl("sincronizacao.html"));
    });
    $('[data-app-link="subscribers"]').each((_, element) => {
        element.setAttribute("href", buildPageUrl("assinantes.html"));
    });
    $('[data-app-link="subscriber-connections"]').each((_, element) => {
        element.setAttribute("href", buildPageUrl("conexoes-assinantes.html"));
    });
    $('[data-app-link="sync-policies"]').each((_, element) => {
        element.setAttribute("href", buildPageUrl("politicas-sincronizacao.html"));
    });
    $('[data-app-link="sync-pendings"]').each((_, element) => {
        element.setAttribute("href", buildPageUrl("pendencias-sincronizacao.html"));
    });
}

function buildPageUrl(pathname, hash) {
    const params = new URLSearchParams();

    params.set("api", runtimeConfig.mode === "api" ? "1" : "0");
    if (runtimeConfig.apiBaseUrl) {
        params.set("baseUrl", runtimeConfig.apiBaseUrl);
    }

    const queryString = params.toString();
    return "./" + pathname + (queryString ? "?" + queryString : "") + (hash || "");
}

function initWidgets() {
    if (state.page === "home") {
        initHomeWidgets();
    }

    if (state.page === "parameter") {
        initParameterPageWidgets();
        return;
    }

    $("#parameterSelector").kendoDropDownList({
        optionLabel: "Selecione um parametro",
        dataTextField: "name",
        dataValueField: "id",
        filter: "contains",
        dataSource: new kendo.data.DataSource({ data: [], group: { field: "groupLabel" } }),
        change: () => {
            const widget = $("#parameterSelector").data("kendoDropDownList");
            setCurrentParameterId(widget ? widget.value() : null);
        },
    });
    if ($("#showDeactivatedParametersInput").length) {
        const checkbox = $("#showDeactivatedParametersInput");
        checkbox.prop("checked", Boolean(state.parameterFilters.showDeactivated));
        checkbox.on("change", () => {
            setShowDeactivatedParameters(checkbox.is(":checked"));
        });
    }

    bindButton("#newParameterButton", () => state.page === "parameter" ? navigateToGeneralCrudForm("parameter") : openParameterEditor());
    bindButton("#editParameterButton", () => {
        const parameter = state.page === "parameter"
            ? requireSelectedGridItem("parametersGrid", "Selecione um parametro para alterar.")
            : getCurrentParameter();
        if (!parameter) {
            notify("Selecione um parametro para editar.", "warning");
            return;
        }

        return state.page === "parameter" ? navigateToGeneralCrudForm("parameter", parameter) : openParameterEditor(parameter);
    });
    bindButton("#deleteParameterButton", () => deleteParameter(state.page === "parameter"
        ? requireSelectedGridItem("parametersGrid", "Selecione um parametro para excluir.")
        : getCurrentParameter()));
    bindButton("#copyParameterButton", () => openParameterCopyWizard());
    bindButton("#refreshDataButton", async () => {
        await refreshAndRender("Dados atualizados.");
    }, { icon: "reload" });

    bindButton("#newParameterGroupButton", () => state.page === "parameter-group" ? navigateToGeneralCrudForm("parameterGroup") : openParameterGroupEditor());
    bindButton("#editParameterGroupButton", () => {
        const item = requireSelectedGridItem("parameterGroupsGrid", "Selecione um grupo de parametros para editar.");
        return state.page === "parameter-group" ? navigateToGeneralCrudForm("parameterGroup", item) : openParameterGroupEditor(item);
    });
    bindButton("#deleteParameterGroupButton", () => deleteParameterGroup(requireSelectedGridItem("parameterGroupsGrid", "Selecione um grupo de parametros para excluir.")));
    bindButton("#openParameterGroupsCatalogButton", () => { window.location.href = buildPageUrl("grupos-parametros.html"); });

    bindButton("#newConditionButton", () => state.page === "condition" ? navigateToGeneralCrudForm("condition") : openConditionEditor());
    bindButton("#editConditionButton", () => {
        const item = requireSelectedGridItem("conditionsGrid", "Selecione uma condicao para editar.");
        return state.page === "condition" ? navigateToGeneralCrudForm("condition", item) : openConditionEditor(item);
    });
    bindButton("#deleteConditionButton", () => deleteCondition(requireSelectedGridItem("conditionsGrid", "Selecione uma condicao para excluir.")));

    bindButton("#newOptionListButton", () => state.page === "option-list" ? navigateToGeneralCrudForm("optionList") : openOptionListEditor());
    bindButton("#editOptionListButton", () => {
        const item = requireSelectedGridItem("optionListsGrid", "Selecione uma lista para editar.");
        return state.page === "option-list" ? navigateToGeneralCrudForm("optionList", item) : openOptionListEditor(item);
    });
    bindButton("#deleteOptionListButton", () => deleteOptionList(requireSelectedGridItem("optionListsGrid", "Selecione uma lista para excluir.")));
    bindButton("#manageOptionListItemsButton", () => {
        const item = requireSelectedGridItem("optionListsGrid", "Selecione uma lista para gerenciar os itens.");
        if (state.page === "option-list") {
            window.location.href = appendQueryParameter(buildPageUrl("itens-lista.html"), "optionListId", String(item.id));
            return;
        }
        openListItemsWindow(item);
    });
    bindButton("#openOptionListsCatalogButton", () => { window.location.href = buildPageUrl("listas.html"); });

    bindButton("#newResultFieldButton", () => state.page === "result-field" ? navigateToGeneralCrudForm("resultField") : openResultFieldEditor());
    bindButton("#editResultFieldButton", () => {
        const item = requireSelectedGridItem("resultFieldsGrid", "Selecione um campo de resultado para editar.");
        return state.page === "result-field" ? navigateToGeneralCrudForm("resultField", item) : openResultFieldEditor(item);
    });
    bindButton("#deleteResultFieldButton", () => deleteResultField(requireSelectedGridItem("resultFieldsGrid", "Selecione um campo de resultado para excluir.")));

    bindButton("#newOutcomeButton", () => state.page === "outcome" ? navigateToOutcomeForm() : openOutcomeEditor());
    bindButton("#editOutcomeButton", () => {
        const item = requireSelectedGridItem("outcomesGrid", "Selecione uma combinacao para editar.");
        return state.page === "outcome" ? navigateToOutcomeForm(item) : openOutcomeEditor(item);
    });
    bindButton("#deleteOutcomeButton", () => deleteOutcome(requireSelectedGridItem("outcomesGrid", "Selecione uma combinacao para excluir.")));

    bindButton("#newValidationRuleButton", () => state.page === "validation-rule" ? navigateToValidationRuleForm() : openValidationRuleEditor());
    bindButton("#editValidationRuleButton", () => {
        const item = requireSelectedGridItem("validationRulesGrid", "Selecione uma validacao para editar.");
        return state.page === "validation-rule" ? navigateToValidationRuleForm(item) : openValidationRuleEditor(item);
    });
    bindButton("#deleteValidationRuleButton", () => deleteValidationRule(requireSelectedGridItem("validationRulesGrid", "Selecione uma validacao para excluir.")));

    bindButton("#newRuleButton", () => state.page === "rule" ? navigateToRuleForm() : openRuleEditor());
    bindButton("#editRuleButton", () => {
        const item = requireSelectedGridItem("rulesGrid", "Selecione uma regra para criar uma nova versao.");
        return state.page === "rule" ? navigateToRuleForm(item) : openRuleVersionEditor(item);
    });
    bindButton("#expireRuleButton", () => openRuleExpirationEditor(requireSelectedGridItem("rulesGrid", "Selecione uma regra para encerrar a vigencia.")));
    bindButton("#deleteRuleButton", () => deleteRule(requireSelectedGridItem("rulesGrid", "Selecione uma regra para excluir.")));
    bindButton("#clearRuleSearchButton", () => setRuleSearchTerm(""));
    bindButton("#clearRuleGenericConditionFilterButton", () => setRuleGenericConditionFilter(null));
    bindButton("#clearRuleLookupSearchButton", () => setRuleLookupSearchTerm(""));

    bindButton("#runEvaluationButton", () => runEvaluation(), { themeColor: "primary" });
    bindButton("#clearEvaluationButton", () => clearEvaluationForm());
    bindButton("#showRuleLookupAuditButton", () => showRuleLookupAuditForLastEvaluation());

    bindButton("#newDatabaseRepositoryButton", () => state.page === "database-repository" ? navigateToGeneralCrudForm("databaseRepository") : openDatabaseRepositoryEditor());
    bindButton("#quickNewDatabaseRepositoryButton", () => openDatabaseRepositoryEditor());
    bindButton("#editDatabaseRepositoryButton", () => {
        const item = requireSelectedGridItem("databaseRepositoriesGrid", "Selecione um repositorio BD para editar.");
        return state.page === "database-repository" ? navigateToGeneralCrudForm("databaseRepository", item) : openDatabaseRepositoryEditor(item);
    });
    bindButton("#deleteDatabaseRepositoryButton", () => deleteDatabaseRepository(requireSelectedGridItem("databaseRepositoriesGrid", "Selecione um repositorio BD para excluir.")));
    bindButton("#openDatabaseRepositoriesCatalogButton", () => { window.location.href = buildPageUrl("repositorios-bd.html"); });

    bindButton("#newApiRepositoryButton", () => state.page === "api-repository" ? navigateToGeneralCrudForm("apiRepository") : openApiRepositoryEditor());
    bindButton("#quickNewApiRepositoryButton", () => openApiRepositoryEditor());
    bindButton("#editApiRepositoryButton", () => {
        const item = requireSelectedGridItem("apiRepositoriesGrid", "Selecione um repositorio API para editar.");
        return state.page === "api-repository" ? navigateToGeneralCrudForm("apiRepository", item) : openApiRepositoryEditor(item);
    });
    bindButton("#deleteApiRepositoryButton", () => deleteApiRepository(requireSelectedGridItem("apiRepositoriesGrid", "Selecione um repositorio API para excluir.")));
    bindButton("#openApiRepositoriesCatalogButton", () => { window.location.href = buildPageUrl("repositorios-api.html"); });

    bindButton("#newDataSourceButton", () => state.page === "data-source" ? navigateToGeneralCrudForm("dataSource") : openDataSourceEditor());
    bindButton("#quickNewDataSourceButton", () => openDataSourceEditor());
    bindButton("#editDataSourceButton", () => {
        const item = requireSelectedGridItem("dataSourcesGrid", "Selecione uma fonte de dados para editar.");
        return state.page === "data-source" ? navigateToGeneralCrudForm("dataSource", item) : openDataSourceEditor(item);
    });
    bindButton("#deleteDataSourceButton", () => deleteDataSource(requireSelectedGridItem("dataSourcesGrid", "Selecione uma fonte de dados para excluir.")));
    bindButton("#openDataSourcesCatalogButton", () => { window.location.href = buildPageUrl("fontes-dados.html"); });
    bindButton("#openGlobalCacheSettingsButton", () => openGlobalCacheSettingsEditor());
    bindButton("#openTenantSourceSettingsButton", () => openTenantSourceSettingsEditor());

    bindButton("#newSubscriberButton", () => navigateToSyncForm("assinante-form.html"));
    bindButton("#editSubscriberButton", () => navigateToSyncForm("assinante-form.html", requireSelectedGridItem("subscribersGrid", "Selecione um assinante para editar.")));
    bindButton("#newSubscriberConnectionButton", () => navigateToSyncForm("conexao-assinante-form.html"));
    bindButton("#editSubscriberConnectionButton", () => navigateToSyncForm("conexao-assinante-form.html", requireSelectedGridItem("subscriberConnectionsGrid", "Selecione uma conexao para editar.")));
    bindButton("#newSynchronizationPolicyButton", () => navigateToSyncForm("politica-sincronizacao-form.html"));
    bindButton("#editSynchronizationPolicyButton", () => navigateToSyncForm("politica-sincronizacao-form.html", requireSelectedGridItem("synchronizationPoliciesGrid", "Selecione uma politica para editar.")));
    bindButton("#newSynchronizationPendingButton", () => navigateToSyncForm("pendencia-sincronizacao-form.html"));
    bindButton("#editSynchronizationPendingButton", () => navigateToSyncForm("pendencia-sincronizacao-form.html", requireSelectedGridItem("synchronizationPendingsGrid", "Selecione uma pendencia para editar.")));
    bindCrudFormButtons();
    bindButton("#acceptSynchronizationPendingButton", () => applySynchronizationPendingAction("accept"));
    bindButton("#rejectSynchronizationPendingButton", () => applySynchronizationPendingAction("reject"));
    bindButton("#markSynchronizationPendingAppliedButton", () => applySynchronizationPendingAction("applied"));
    bindButton("#markSynchronizationPendingErrorButton", () => applySynchronizationPendingAction("error"));

    initSynchronizationFormWidgets();

    if ($("#ruleGenericConditionFilter").length) {
        $("#ruleGenericConditionFilter").kendoDropDownList({
            optionLabel: "Todas as regras",
            dataTextField: "name",
            dataValueField: "id",
            filter: "contains",
            dataSource: [],
            change: () => {
                const widget = $("#ruleGenericConditionFilter").data("kendoDropDownList");
                setRuleGenericConditionFilter(widget ? widget.value() : null);
            },
        });
    }

    if ($("#ruleSearchInput").length) {
        $("#ruleSearchInput").kendoTextBox({ placeholder: "Nome, combinacao ou clausula" });
        $("#ruleSearchInput").on("input", (event) => {
            setRuleSearchTerm(event.target.value);
        });
    }

    if ($("#ruleLookupSearchInput").length) {
        $("#ruleLookupSearchInput").kendoTextBox({ placeholder: "Nome, combinacao, clausula ou valor" });
        $("#ruleLookupSearchInput").on("input", (event) => {
            setRuleLookupSearchTerm(event.target.value);
        });
    }
}

function initHomeWidgets() {
    const userSelector = $("#mockUserSelector");
    if (userSelector.length) {
        userSelector.kendoDropDownList({
            dataTextField: "label",
            dataValueField: "value",
            dataSource: MOCK_USER_OPTIONS,
            change: () => persistMockSelection(MOCK_CURRENT_USER_STORAGE_KEY, getWidgetValue("mockUserSelector")),
        });
    }

    const subscriberSelector = $("#mockSubscriberSelector");
    if (subscriberSelector.length) {
        subscriberSelector.kendoDropDownList({
            optionLabel: "Sem assinante",
            dataTextField: "label",
            dataValueField: "value",
            dataSource: [],
            change: () => persistMockSelection(MOCK_CURRENT_SUBSCRIBER_STORAGE_KEY, getWidgetValue("mockSubscriberSelector")),
        });
    }
}

function initParameterPageWidgets() {
    if ($("#showDeactivatedParametersInput").length) {
        const checkbox = $("#showDeactivatedParametersInput");
        checkbox.prop("checked", Boolean(state.parameterFilters.showDeactivated));
        checkbox.on("change", () => {
            setShowDeactivatedParameters(checkbox.is(":checked"));
        });
    }

    bindButton("#newParameterButton", () => navigateToGeneralCrudForm("parameter"));
    bindButton("#editParameterButton", () => {
        const parameter = requireSelectedGridItem("parametersGrid", "Selecione um parametro para alterar.");
        if (!parameter) {
            return;
        }

        return navigateToGeneralCrudForm("parameter", parameter);
    });
    bindButton("#deleteParameterButton", () => deleteParameter(requireSelectedGridItem("parametersGrid", "Selecione um parametro para excluir.")));
    bindButton("#copyParameterButton", () => openParameterCopyWizard());
    bindButton("#refreshDataButton", async () => {
        await refreshAndRender("Dados atualizados.");
    }, { icon: "reload" });
}

function initWindows() {
    if (state.page === "parameter") {
        initParameterPageWindows();
        return;
    }

    $("#genericEditorWindow").kendoWindow({
        modal: true,
        visible: false,
        width: 760,
        actions: ["Close"],
    });
    $("#outcomeEditorWindow").kendoWindow({
        modal: true,
        visible: false,
        width: 880,
        title: "Nova combinacao",
        actions: ["Close"],
    });
    $("#validationRuleEditorWindow").kendoWindow({
        modal: true,
        visible: false,
        width: 960,
        title: "Nova validacao",
        actions: ["Close"],
    });
    $("#ruleEditorWindow").kendoWindow({
        modal: true,
        visible: false,
        width: 920,
        title: "Nova regra",
        actions: ["Close"],
    });
    $("#listItemsWindow").kendoWindow({
        modal: true,
        visible: false,
        width: 840,
        title: "Itens da lista",
        actions: ["Close"],
    });
    initializeCatalogWindow("#parameterGroupsCatalogWindow", 980, "Grupos de parametros");
    initializeCatalogWindow("#optionListsCatalogWindow", 1080, "Listas reutilizaveis");
    initializeCatalogWindow("#databaseRepositoriesCatalogWindow", 1140, "Repositorios BD");
    initializeCatalogWindow("#apiRepositoriesCatalogWindow", 1140, "Repositorios API");
    initializeCatalogWindow("#dataSourcesCatalogWindow", 1180, "Fontes de dados");
    $("#parameterCopyWindow").kendoWindow({
        modal: true,
        visible: false,
        width: 1120,
        title: "Assistente de copia de parametro",
        actions: ["Close"],
    });
    $("#ruleLookupWindow").kendoWindow({
        modal: true,
        visible: false,
        width: 1180,
        title: "Selecionar regra do parametro",
        actions: ["Close"],
        close: () => {
            if (!state.ruleLookupContext) {
                return;
            }

            const context = state.ruleLookupContext;
            state.ruleLookupContext = null;
            if (typeof context.resolve === "function") {
                context.resolve(null);
            }
        },
    });

    state.windows.genericEditor = $("#genericEditorWindow").data("kendoWindow");
    state.windows.outcomeEditor = $("#outcomeEditorWindow").data("kendoWindow");
    state.windows.validationRuleEditor = $("#validationRuleEditorWindow").data("kendoWindow");
    state.windows.ruleEditor = $("#ruleEditorWindow").data("kendoWindow");
    state.windows.listItemsWindow = $("#listItemsWindow").data("kendoWindow");
    state.windows.parameterGroupsCatalog = $("#parameterGroupsCatalogWindow").data("kendoWindow");
    state.windows.optionListsCatalog = $("#optionListsCatalogWindow").data("kendoWindow");
    state.windows.databaseRepositoriesCatalog = $("#databaseRepositoriesCatalogWindow").data("kendoWindow");
    state.windows.apiRepositoriesCatalog = $("#apiRepositoriesCatalogWindow").data("kendoWindow");
    state.windows.dataSourcesCatalog = $("#dataSourcesCatalogWindow").data("kendoWindow");
    state.windows.parameterCopy = $("#parameterCopyWindow").data("kendoWindow");
    state.windows.ruleLookup = $("#ruleLookupWindow").data("kendoWindow");

    bindButton("#cancelGenericEditorButton", () => state.windows.genericEditor.close());
    bindButton("#saveGenericEditorButton", null, { themeColor: "primary", icon: "save" });
    bindButton("#cancelOutcomeButton", () => state.windows.outcomeEditor.close());
    bindButton("#saveOutcomeButton", null, { themeColor: "primary", icon: "save" });
    bindButton("#cancelValidationRuleButton", () => state.windows.validationRuleEditor.close());
    bindButton("#saveValidationRuleButton", null, { themeColor: "primary", icon: "save" });
    bindButton("#addValidationCriterionButton", () => addValidationCriterionRow(), { icon: "plus" });
    bindButton("#cancelRuleButton", () => state.windows.ruleEditor.close());
    bindButton("#saveRuleButton", null, { themeColor: "primary", icon: "save" });
    bindButton("#addClauseButton", () => addClauseRow(), { icon: "plus" });
    bindButton("#newListItemButton", () => state.page === "option-list-item" ? navigateToGeneralCrudForm("optionListItem") : openOptionListItemEditor());
    bindButton("#editListItemButton", () => {
        const item = requireSelectedGridItem("optionListItemsGrid", "Selecione um item para editar.");
        return state.page === "option-list-item" ? navigateToGeneralCrudForm("optionListItem", item) : openOptionListItemEditor(item);
    });
    bindButton("#deleteListItemButton", () => deleteOptionListItem(requireSelectedGridItem("optionListItemsGrid", "Selecione um item para excluir.")));
    bindButton("#cancelParameterCopyButton", () => closeParameterCopyWizard());
    bindButton("#backParameterCopyButton", () => moveParameterCopyWizard(-1));
    bindButton("#nextParameterCopyButton", () => moveParameterCopyWizard(1), { themeColor: "primary" });
    bindButton("#finishParameterCopyButton", () => finishParameterCopyWizard(), { themeColor: "primary", icon: "copy" });
    bindButton("#cancelRuleLookupButton", () => finalizeRuleLookupWindow(null));
    bindButton("#confirmRuleLookupButton", () => confirmRuleLookupSelection(), { themeColor: "primary", icon: "check" });

    $("#outcomeCodeInput").kendoTextBox();
    $("#outcomeNameInput").kendoTextBox();
    $("#outcomeDescriptionInput").kendoTextArea({ rows: 3, placeholder: "Descreva quando esta combinacao deve ser usada." });

    $("#validationRuleCodeInput").kendoTextBox();
    $("#validationRuleNameInput").kendoTextBox();
    $("#validationRuleAllowedValuesInput").kendoTextBox({ placeholder: "Ex.: r, t, w" });
    $("#validationRuleMessageInput").kendoTextBox();
    $("#validationRuleDescriptionInput").kendoTextArea({ rows: 3, placeholder: "Descreva a finalidade desta validacao." });
    $("#validationRuleActiveInput").kendoSwitch({ checked: true });
    $("#validationRuleTargetTypeInput").kendoDropDownList({
        dataTextField: "label",
        dataValueField: "value",
        dataSource: VALIDATION_FIELD_TYPES,
        change: refreshValidationRuleTargetFieldOptions,
    });
    $("#validationRuleTargetFieldInput").kendoDropDownList({
        optionLabel: "Selecione o campo alvo",
        dataTextField: "label",
        dataValueField: "value",
        dataSource: [],
    });

    $("#ruleNameInput").kendoTextBox();
    $("#rulePriorityInput").kendoNumericTextBox({
        format: "n0",
        decimals: 0,
        min: 0,
        step: 10,
        spinners: false,
        value: null,
        change: updateRulePriorityPreview,
    });
    $("#ruleOutcomeInput").kendoDropDownList({ optionLabel: "Selecione uma combinacao", dataTextField: "name", dataValueField: "id", dataSource: [] });
    $("#ruleActiveInput").kendoSwitch({ checked: true, messages: { checked: "Ativa", unchecked: "Inativa" } });
    $("#ruleValidFromInput").kendoDateTimePicker({ format: "dd/MM/yyyy HH:mm", value: new Date() });
    $("#ruleValidUntilInput").kendoDateTimePicker({ format: "dd/MM/yyyy HH:mm", value: null });
    $("#ruleDescriptionInput").kendoTextArea({ rows: 3, placeholder: "Explique a logica da regra." });

    $("#genericEditorForm").on("submit", async (event) => {
        event.preventDefault();
        if (!state.genericEditorContext) {
            return;
        }

        try {
            const values = collectGenericEditorValues();
            await state.genericEditorContext.onSubmit(values);
            state.windows.genericEditor.close();
        } catch (error) {
            handleError(error);
        }
    });

    $("#outcomeEditorForm").on("submit", async (event) => {
        event.preventDefault();

        try {
            await saveOutcomeEditor();
        } catch (error) {
            handleError(error);
        }
    });

    $("#validationRuleEditorForm").on("submit", async (event) => {
        event.preventDefault();

        try {
            await saveValidationRuleEditor();
        } catch (error) {
            handleError(error);
        }
    });

    $("#ruleEditorForm").on("submit", async (event) => {
        event.preventDefault();

        try {
            await saveRuleEditor();
        } catch (error) {
            handleError(error);
        }
    });

    $("#subscriberForm").on("submit", async (event) => {
        event.preventDefault();
        try {
            requireCrudFormEditing("subscriber");
            await saveSubscriberForm();
        } catch (error) {
            handleError(error);
        }
    });

    $("#subscriberConnectionForm").on("submit", async (event) => {
        event.preventDefault();
        try {
            requireCrudFormEditing("subscriberConnection");
            await saveSubscriberConnectionForm();
        } catch (error) {
            handleError(error);
        }
    });

    $("#synchronizationPolicyForm").on("submit", async (event) => {
        event.preventDefault();
        try {
            requireCrudFormEditing("synchronizationPolicy");
            await saveSynchronizationPolicyForm();
        } catch (error) {
            handleError(error);
        }
    });

    $("#synchronizationPendingForm").on("submit", async (event) => {
        event.preventDefault();
        try {
            requireCrudFormEditing("synchronizationPending");
            await saveSynchronizationPendingForm();
        } catch (error) {
            handleError(error);
        }
    });
}

function initParameterPageWindows() {
    $("#parameterCopyWindow").kendoWindow({
        modal: true,
        visible: false,
        width: 1120,
        title: "Assistente de copia de parametro",
        actions: ["Close"],
    });

    state.windows.parameterCopy = $("#parameterCopyWindow").data("kendoWindow");

    bindButton("#cancelParameterCopyButton", () => closeParameterCopyWizard());
    bindButton("#backParameterCopyButton", () => moveParameterCopyWizard(-1));
    bindButton("#nextParameterCopyButton", () => moveParameterCopyWizard(1), { themeColor: "primary" });
    bindButton("#finishParameterCopyButton", () => finishParameterCopyWizard(), { themeColor: "primary", icon: "copy" });
}

function initGrids() {
    if (state.page === "parameter") {
        initParameterPageGrids();
        return;
    }

    createReadOnlyGrid("subscribersGrid", [
        { field: "code", title: "Codigo", width: 150 },
        { field: "name", title: "Assinante", width: 240 },
        { field: "tenantCustomCode", title: "Tenant", width: 150, template: (item) => htmlEncode(item.tenantCustomCode || "-") },
        { title: "Status", width: 110, template: (item) => item.active ? '<span class="status-pill ok">Ativo</span>' : '<span class="status-pill warn">Inativo</span>' },
        { field: "createdAt", title: "Criado em", width: 170, template: (item) => htmlEncode(formatDateTime(item.createdAt)) },
        { field: "description", title: "Descricao", template: (item) => htmlEncode(item.description || "-") },
    ], "Nenhum assinante cadastrado.", { height: 420, pageSize: 10, onDoubleClick: (item) => navigateToSyncForm("assinante-form.html", item) });

    createReadOnlyGrid("subscriberConnectionsGrid", [
        { title: "Assinante", width: 220, template: (item) => htmlEncode(resolveSubscriberName(item.subscriberId)) },
        { field: "code", title: "Codigo", width: 130 },
        { field: "name", title: "Conexao", width: 220 },
        { title: "Tipo", width: 130, template: (item) => htmlEncode(getSubscriberConnectionTypeLabel(item.connectionType)) },
        { title: "Destino", template: (item) => htmlEncode(buildSubscriberConnectionTarget(item)) },
        { title: "Status", width: 110, template: (item) => item.active ? '<span class="status-pill ok">Ativa</span>' : '<span class="status-pill warn">Inativa</span>' },
        { title: "Vigencia", width: 240, template: (item) => htmlEncode(buildValidityLabel(item.validFrom, item.validUntil)) },
    ], "Nenhuma conexao de assinante cadastrada.", { height: 420, pageSize: 10, onDoubleClick: (item) => navigateToSyncForm("conexao-assinante-form.html", item) });

    createReadOnlyGrid("synchronizationPoliciesGrid", [
        { title: "Tabela", width: 170, template: (item) => htmlEncode(getSyncTargetTableLabel(item.targetTable)) },
        { title: "Politica", width: 140, template: (item) => htmlEncode(getSyncPolicyModeLabel(item.mode)) },
        { title: "Assinante", width: 190, template: (item) => htmlEncode(resolveSubscriberName(item.subscriberId) || "Todos") },
        { title: "Grupo", width: 180, template: (item) => htmlEncode(resolveParameterGroupName(item.parameterGroupId) || "Todos") },
        { field: "parameterType", title: "Tipo", width: 130, template: (item) => htmlEncode(item.parameterType || "Todos") },
        { title: "Parametro", width: 190, template: (item) => htmlEncode(resolveParameterName(item.parameterId) || "Todos") },
        { title: "Aceite", width: 90, template: (item) => item.requiresAcceptance ? "Sim" : "Nao" },
        { title: "Obrig.", width: 90, template: (item) => item.mandatory ? "Sim" : "Nao" },
        { title: "Status", width: 110, template: (item) => item.active ? '<span class="status-pill ok">Ativa</span>' : '<span class="status-pill warn">Inativa</span>' },
        { title: "Vigencia", width: 240, template: (item) => htmlEncode(buildValidityLabel(item.validFrom, item.validUntil)) },
    ], "Nenhuma politica de sincronizacao cadastrada.", { height: 440, pageSize: 10, onDoubleClick: (item) => navigateToSyncForm("politica-sincronizacao-form.html", item) });

    createReadOnlyGrid("synchronizationPendingsGrid", [
        { title: "Assinante", width: 220, template: (item) => htmlEncode(resolveSubscriberName(item.subscriberId)) },
        { title: "Status", width: 160, template: (item) => htmlEncode(getSyncPendingStatusLabel(item.status)) },
        { title: "Operacao", width: 120, template: (item) => htmlEncode(getSyncPendingOperationLabel(item.operation)) },
        { title: "Origem", width: 220, template: (item) => htmlEncode(buildSynchronizationPendingSource(item)) },
        { title: "Parametro", width: 190, template: (item) => htmlEncode(resolveParameterName(item.parameterId) || "-") },
        { field: "createdAt", title: "Criada em", width: 170, template: (item) => htmlEncode(formatDateTime(item.createdAt)) },
        { field: "errorMessage", title: "Mensagem", template: (item) => htmlEncode(item.errorMessage || "-") },
    ], "Nenhuma pendencia de sincronizacao cadastrada.", { height: 440, pageSize: 10, onDoubleClick: (item) => navigateToSyncForm("pendencia-sincronizacao-form.html", item) });

    createReadOnlyGrid("parameterGroupsGrid", [
        { field: "code", title: "Codigo", width: 140 },
        { field: "name", title: "Grupo", width: 220 },
        { field: "description", title: "Descricao", template: (item) => htmlEncode(item.description || "-") },
    ], "Nenhum grupo de parametros cadastrado.", { height: 320, onDoubleClick: (item) => state.page === "parameter-group" ? navigateToGeneralCrudForm("parameterGroup", item) : openParameterGroupEditor(item) });

    createReadOnlyGrid("parametersGrid", [
        { field: "code", title: "Codigo", width: 150 },
        { field: "name", title: "Parametro", width: 240 },
        { title: "Grupo", width: 190, template: (item) => htmlEncode(resolveParameterGroupLabel(item)) },
        { field: "parameterType", title: "Tipo", width: 130, template: (item) => htmlEncode(item.parameterType || "-") },
        { title: "Cache", width: 100, template: (item) => item.ruleLookupCacheEnabled === false ? "Inativo" : "Ativo" },
        { title: "Desativacao", width: 150, template: (item) => htmlEncode(formatDate(item.deactivationDate)) },
        { title: "Cadastros vinculados", width: 220, sortable: false, template: (item) => buildParameterChildCatalogMenu(item) },
        { field: "description", title: "Descricao", template: (item) => htmlEncode(item.description || "-") },
    ], "Nenhum parametro cadastrado.", { height: 420, pageSize: 10, onDoubleClick: (item) => navigateToGeneralCrudForm("parameter", item), onDataBound: bindParameterGridChildMenus });

    (state.page === "condition" ? createRemoteReadOnlyGrid : createReadOnlyGrid)("conditionsGrid", [
        { field: "code", title: "Codigo", width: 130 },
        { field: "name", title: "Nome", width: 180 },
        { title: "Tipo", width: 110, template: (item) => htmlEncode(getFieldTypeLabel(item.fieldType)) },
        { title: "Origem", width: 180, template: (item) => htmlEncode(buildSourceLabel(item)) },
        { title: "Depende de", width: 180, template: (item) => htmlEncode(resolveConditionName(item.dependsOnConditionId) || "-") },
        { title: "Multiplos valores", width: 140, template: (item) => item.multipleValues ? "Sim" : "Nao" },
        { title: "Peso", width: 90, template: (item) => htmlEncode(String(readInteger(item.weight, 0))) },
        { title: "Preenchimento obrigatorio", width: 170, template: (item) => item.required ? "Sim" : "Nao" },
        { field: "description", title: "Descricao", template: (item) => htmlEncode(item.description || "-") },
    ], "Nenhuma condicao cadastrada.", {
        height: 360,
        pageSize: 10,
        onDoubleClick: (item) => state.page === "condition" ? navigateToGeneralCrudForm("condition", item) : openConditionEditor(item),
        readPage: ({ page, pageSize }) => state.api.listConditionsPage({
            page,
            itemsPerPage: pageSize,
            parameterId: state.currentParameterId,
        }),
    });

    createReadOnlyGrid("optionListsGrid", [
        { field: "code", title: "Codigo", width: 140 },
        { field: "name", title: "Lista", width: 220 },
        { field: "itemCount", title: "Itens", width: 90 },
        { field: "description", title: "Descricao", template: (item) => htmlEncode(item.description || "-") },
    ], "Nenhuma lista cadastrada.", { height: 320, onDoubleClick: (item) => state.page === "option-list" ? navigateToGeneralCrudForm("optionList", item) : openOptionListEditor(item) });

    createReadOnlyGrid("resultFieldsGrid", [
        { field: "code", title: "Codigo", width: 130 },
        { field: "name", title: "Campo", width: 220 },
        { title: "Tipo", width: 110, template: (item) => htmlEncode(getFieldTypeLabel(item.fieldType)) },
        { title: "Origem", width: 180, template: (item) => htmlEncode(buildSourceLabel(item)) },
        { title: "Multiplos valores", width: 140, template: (item) => item.multipleValues ? "Sim" : "Nao" },
        { title: "Obrigatorio", width: 110, template: (item) => item.required ? "Sim" : "Nao" },
        { field: "description", title: "Descricao", template: (item) => htmlEncode(item.description || "-") },
    ], "Nenhum campo de resultado cadastrado.", { height: 320, onDoubleClick: (item) => state.page === "result-field" ? navigateToGeneralCrudForm("resultField", item) : openResultFieldEditor(item) });

    createReadOnlyGrid("outcomesGrid", [
        { field: "code", title: "Codigo", width: 130 },
        { field: "name", title: "Combinacao", width: 220 },
        { title: "Valores", template: (item) => htmlEncode(buildOutcomeSummary(item.resultValues)) },
        { field: "description", title: "Descricao", template: (item) => htmlEncode(item.description || "-") },
    ], "Nenhuma combinacao cadastrada.", { height: 340, onDoubleClick: (item) => state.page === "outcome" ? navigateToOutcomeForm(item) : openOutcomeEditor(item) });

    createReadOnlyGrid("validationRulesGrid", [
        { field: "code", title: "Codigo", width: 130 },
        { field: "name", title: "Validacao", width: 220 },
        { title: "Alvo", width: 220, template: (item) => htmlEncode(buildValidationRuleTargetLabel(item)) },
        { title: "Criterios", template: (item) => htmlEncode(buildValidationRuleCriteriaSummary(item.criteria)) },
        { title: "Permitidos", width: 180, template: (item) => htmlEncode((item.allowedValues || []).join(", ") || "-") },
        { title: "Status", width: 110, template: (item) => item.active ? '<span class="status-pill ok">Ativa</span>' : '<span class="status-pill warn">Inativa</span>' },
    ], "Nenhuma validacao cruzada cadastrada.", { height: 360, onDoubleClick: (item) => state.page === "validation-rule" ? navigateToValidationRuleForm(item) : openValidationRuleEditor(item) });

    createReadOnlyGrid("rulesGrid", [
        { field: "name", title: "Regra", width: 220 },
        { title: "Informada", width: 100, template: (item) => htmlEncode(formatManualPriority(item.priority)) },
        { title: "Calculada", width: 100, template: (item) => htmlEncode(String(resolveRuleCalculatedPriority(item))) },
        { title: "Considerada", width: 110, template: (item) => htmlEncode(String(resolveRuleConsideredPriority(item))) },
        { title: "Condicoes", width: 110, template: (item) => htmlEncode(String(resolveRuleSpecificConditionCount(item))) },
        { title: "Vigencia", width: 240, template: (item) => htmlEncode(buildRuleValidityLabel(item)) },
        { title: "Combinacao", width: 220, template: (item) => htmlEncode(resolveOutcomeName(item.outcomeId)) },
        { title: "Clausulas", template: (item) => htmlEncode(buildClauseSummary(item.clauses)) },
        { title: "Status", width: 110, template: (item) => item.active ? '<span class="status-pill ok">Ativa</span>' : '<span class="status-pill warn">Inativa</span>' },
    ], "Nenhuma regra cadastrada.", { height: 420, onDoubleClick: (item) => state.page === "rule" ? navigateToRuleForm(item) : openRuleVersionEditor(item) });

    createReadOnlyGrid("evaluationHistoryGrid", [
        { field: "matchedAt", title: "Data", width: 170, template: (item) => htmlEncode(formatDateTime(item.matchedAt)) },
        { title: "Combinacao", width: 220, template: (item) => htmlEncode(item.matchedOutcomeName || "Nenhuma") },
        { title: "Regra", width: 200, template: (item) => htmlEncode(item.matchedRuleName || "-") },
        { field: "message", title: "Mensagem", template: (item) => htmlEncode(item.message || "-") },
        { title: "Status", width: 110, template: (item) => item.matched ? '<span class="status-pill ok">Encontrado</span>' : '<span class="status-pill danger">Sem regra</span>' },
    ], "Nenhuma avaliacao executada.", { height: 340 });

    createReadOnlyGrid("databaseRepositoriesGrid", [
        { field: "code", title: "Codigo", width: 120 },
        { field: "name", title: "Repositorio", width: 220 },
        { field: "driver", title: "Driver", width: 120 },
        { title: "Conexao", template: (item) => htmlEncode(buildDatabaseRepositorySummary(item)) },
    ], "Nenhum repositorio BD cadastrado.", { height: 300, onDoubleClick: (item) => state.page === "database-repository" ? navigateToGeneralCrudForm("databaseRepository", item) : openDatabaseRepositoryEditor(item) });

    createReadOnlyGrid("apiRepositoriesGrid", [
        { field: "code", title: "Codigo", width: 120 },
        { field: "name", title: "Repositorio", width: 220 },
        { field: "baseUrl", title: "Base URL", template: (item) => htmlEncode(item.baseUrl || "-") },
        { title: "Auth", width: 140, template: (item) => htmlEncode(getApiAuthTypeLabel(item.authType)) },
    ], "Nenhum repositorio API cadastrado.", { height: 300, onDoubleClick: (item) => state.page === "api-repository" ? navigateToGeneralCrudForm("apiRepository", item) : openApiRepositoryEditor(item) });

    createReadOnlyGrid("dataSourcesGrid", [
        { field: "code", title: "Codigo", width: 120 },
        { field: "name", title: "Fonte", width: 220 },
        { title: "Repositorio", width: 180, template: (item) => htmlEncode(resolveDataSourceRepositoryName(item)) },
        { title: "Configuracao", template: (item) => htmlEncode(buildDataSourceSummary(item)) },
    ], "Nenhuma fonte de dados cadastrada.", { height: 320, onDoubleClick: (item) => state.page === "data-source" ? navigateToGeneralCrudForm("dataSource", item) : openDataSourceEditor(item) });

    createReadOnlyGrid("optionListItemsGrid", [
        { field: "code", title: "Codigo", width: 120 },
        { field: "label", title: "Rotulo", width: 220 },
        { field: "value", title: "Valor", width: 180 },
        { field: "parentValue", title: "Valor pai", width: 160, template: (item) => htmlEncode(item.parentValue || "-") },
        { field: "sortOrder", title: "Ordem", width: 90 },
        { title: "Status", width: 110, template: (item) => item.active ? '<span class="status-pill ok">Ativo</span>' : '<span class="status-pill warn">Inativo</span>' },
    ], "Nenhum item cadastrado nesta lista.", { height: 360, onDoubleClick: (item) => state.page === "option-list-item" ? navigateToGeneralCrudForm("optionListItem", item) : openOptionListItemEditor(item) });
}

function initParameterPageGrids() {
    createRemoteReadOnlyGrid("parametersGrid", [
        { field: "code", title: "Codigo", width: 150 },
        { field: "name", title: "Parametro", width: 240 },
        { title: "Grupo", width: 190, template: (item) => htmlEncode(resolveParameterGroupLabel(item)) },
        { field: "parameterType", title: "Tipo", width: 130, template: (item) => htmlEncode(item.parameterType || "-") },
        { title: "Cache", width: 100, template: (item) => item.ruleLookupCacheEnabled === false ? "Inativo" : "Ativo" },
        { title: "Desativacao", width: 150, template: (item) => htmlEncode(formatDate(item.deactivationDate)) },
        { title: "Cadastros vinculados", width: 220, sortable: false, template: (item) => buildParameterChildCatalogMenu(item) },
        { field: "description", title: "Descricao", template: (item) => htmlEncode(item.description || "-") },
    ], "Nenhum parametro cadastrado.", {
        height: 420,
        pageSize: 10,
        onDoubleClick: (item) => navigateToGeneralCrudForm("parameter", item),
        onDataBound: bindParameterGridChildMenus,
        readPage: ({ page, pageSize }) => state.api.listParametersPage({
            page,
            itemsPerPage: pageSize,
            includeDeactivated: state.parameterFilters.showDeactivated,
        }),
    });
}

function createReadOnlyGrid(elementId, columns, emptyMessage, options = {}) {
    if (!document.getElementById(elementId)) {
        return;
    }

    const dataSource = new kendo.data.DataSource({ data: [], pageSize: options.pageSize || 8 });

    $("#" + elementId).kendoGrid({
        dataSource,
        height: options.height || 360,
        sortable: true,
        pageable: true,
        resizable: true,
        selectable: "row",
        noRecords: { template: emptyMessage },
        dataBound: () => {
            if (typeof options.onDataBound === "function") {
                options.onDataBound();
            }
        },
        columns,
    });

    const grid = $("#" + elementId).data("kendoGrid");
    if (options.onDoubleClick) {
        grid.tbody.on("dblclick", "tr", function handleGridDoubleClick() {
            const item = grid.dataItem(this);
            if (!item) {
                return;
            }

            options.onDoubleClick(item.toJSON ? item.toJSON() : item);
        });
    }

    state.dataSources[elementId] = dataSource;
    state.grids[elementId] = grid;
}

function createRemoteReadOnlyGrid(elementId, columns, emptyMessage, options = {}) {
    if (!document.getElementById(elementId)) {
        return;
    }

    const pageSize = options.pageSize || 10;
    const dataSource = new kendo.data.DataSource({
        transport: {
            read: async (transportOptions) => {
                try {
                    const result = await options.readPage({
                        page: transportOptions.data.page || 1,
                        pageSize: transportOptions.data.pageSize || pageSize,
                    });

                    transportOptions.success({
                        items: (result && result.items) || [],
                        total: (result && result.totalItems) || 0,
                    });
                } catch (error) {
                    transportOptions.error(error);
                }
            },
        },
        schema: {
            data: "items",
            total: "total",
        },
        serverPaging: true,
        pageSize,
    });

    $("#" + elementId).kendoGrid({
        dataSource,
        autoBind: false,
        height: options.height || 360,
        sortable: false,
        pageable: {
            refresh: true,
            pageSizes: [10, 20, 50, 100],
            buttonCount: 5,
        },
        resizable: true,
        selectable: "row",
        noRecords: { template: emptyMessage },
        dataBound: () => {
            if (typeof options.onDataBound === "function") {
                options.onDataBound();
            }
        },
        columns,
    });

    const grid = $("#" + elementId).data("kendoGrid");
    if (options.onDoubleClick) {
        grid.tbody.on("dblclick", "tr", function handleGridDoubleClick() {
            const item = grid.dataItem(this);
            if (!item) {
                return;
            }

            options.onDoubleClick(item.toJSON ? item.toJSON() : item);
        });
    }

    state.dataSources[elementId] = dataSource;
    state.grids[elementId] = grid;
}

function initWorkspaceTabs() {
    const container = $("#workspaceTabStrip");
    if (!container.length) {
        return {
            select() {},
            currentIndex: () => 0,
        };
    }

    const tabList = container.children("ul").first();
    const tabs = tabList.children("li");
    const panels = container.children(".tab-panel");
    let activeIndex = Math.max(tabs.index(tabList.children(".k-active").first()), 0);

    tabs.each((index, element) => {
        const tab = $(element);
        const panel = panels.eq(index);
        const panelId = panel.attr("id") || "workspace-panel-" + index;

        panel.attr({ id: panelId, role: "tabpanel", "aria-labelledby": "workspace-tab-" + index });
        tab.attr({ id: "workspace-tab-" + index, role: "tab", "aria-controls": panelId });

        tab.off(".workspaceTabs");
        tab.on("click.workspaceTabs", (event) => {
            event.preventDefault();
            select(index);
        });
        tab.on("keydown.workspaceTabs", (event) => {
            if (event.key === "Enter" || event.key === " ") {
                event.preventDefault();
                select(index);
                return;
            }

            if (event.key === "ArrowRight") {
                event.preventDefault();
                select((index + 1) % tabs.length);
                return;
            }

            if (event.key === "ArrowLeft") {
                event.preventDefault();
                select((index - 1 + tabs.length) % tabs.length);
            }
        });
    });

    function select(index) {
        const normalizedIndex = Math.max(0, Math.min(index, tabs.length - 1));
        const nextTab = tabs.eq(normalizedIndex);
        const nextPanel = panels.eq(normalizedIndex);

        activeIndex = normalizedIndex;

        tabs.removeClass("k-active").attr({ "aria-selected": "false", tabindex: "-1" });
        panels.removeClass("is-active").attr("hidden", "hidden");

        nextTab.addClass("k-active").attr({ "aria-selected": "true", tabindex: "0" }).trigger("focus");
        nextPanel.addClass("is-active").removeAttr("hidden");
    }

    select(activeIndex >= 0 ? activeIndex : 0);

    return {
        select,
        currentIndex: () => activeIndex,
    };
}

function applyInitialTabRoute() {
    if (state.page !== "parameter" || !state.tabStrip) {
        return;
    }

    const routeMap = {
        "#condicoes": 0,
        "#resultados": 1,
        "#validacoes": 2,
        "#regras": 3,
        "#avaliacao": 4,
        "#integracao": 5,
    };

    const tabIndex = routeMap[window.location.hash];
    if (typeof tabIndex === "number") {
        state.tabStrip.select(tabIndex);
    }
}

function applyInitialHomeRoute() {
    if (state.page !== "home") {
        return;
    }

    const routeMap = {
        "#generalParameterGroupsSection": "parameterGroupsCatalog",
        "#generalListsSection": "optionListsCatalog",
        "#generalDatabaseRepositoriesSection": "databaseRepositoriesCatalog",
        "#generalApiRepositoriesSection": "apiRepositoriesCatalog",
        "#generalDataSourcesSection": "dataSourcesCatalog",
    };

    const windowKey = routeMap[window.location.hash];
    if (windowKey) {
        openCatalogWindow(windowKey);
    }
}

function bindButton(selector, click, options = {}) {
    const elements = $(selector);
    if (!elements.length) {
        return;
    }

    const config = Object.assign({}, options);
    if (click) {
        config.click = async () => {
            try {
                await click();
            } catch (error) {
                handleError(error);
            }
        };
    }

    if (elements.hasClass("action-card-button")) {
        elements.off("click.codex");
        if (config.click) {
            elements.on("click.codex", (event) => {
                event.preventDefault();
                config.click();
            });
        }
        return;
    }

    elements.kendoButton(config);
}

function restoreSavedParameterSelection() {
    let savedParameterId = null;

    try {
        savedParameterId = window.localStorage.getItem(ACTIVE_PARAMETER_STORAGE_KEY);
    } catch (error) {
        console.warn(error);
    }

    if (!state.resources.parameters.length) {
        state.currentParameterId = savedParameterId != null ? Number(savedParameterId) : state.currentParameterId;
        return;
    }

    const availableIds = new Set(state.resources.parameters.map((item) => Number(item.id)));
    if (savedParameterId != null && availableIds.has(Number(savedParameterId))) {
        state.currentParameterId = Number(savedParameterId);
        return;
    }

    state.currentParameterId = state.resources.parameters.length ? Number(state.resources.parameters[0].id) : null;
    persistActiveParameter();
}

function setCurrentParameterId(value) {
    const normalized = value == null || value === "" ? null : Number(value);
    state.currentParameterId = Number.isFinite(normalized) ? normalized : null;
    sanitizeRuleFilterState();
    persistActiveParameter();
    clearEvaluationResult();
    renderApplication();
    refreshCurrentPageRemoteGrids({ force: true, resetPage: true });
}

function persistActiveParameter() {
    try {
        if (state.currentParameterId == null) {
            window.localStorage.removeItem(ACTIVE_PARAMETER_STORAGE_KEY);
        } else {
            window.localStorage.setItem(ACTIVE_PARAMETER_STORAGE_KEY, String(state.currentParameterId));
        }
    } catch (error) {
        console.warn(error);
    }
}

function persistParameterFilterPreferences() {
    try {
        window.localStorage.setItem(
            SHOW_DEACTIVATED_PARAMETERS_STORAGE_KEY,
            state.parameterFilters.showDeactivated ? "1" : "0"
        );
    } catch (error) {
        console.warn(error);
    }
}

function setShowDeactivatedParameters(value) {
    state.parameterFilters.showDeactivated = Boolean(value);
    persistParameterFilterPreferences();
    ensureCurrentParameterStillExists();
    renderApplication();
    refreshCurrentPageRemoteGrids({ force: true, resetPage: true });
}

function renderApplication() {
    ensureCurrentParameterStillExists();
    sanitizeRuleFilterState();
    syncAppLinks();
    renderHomeDashboard();
    renderParameterSelector();
    renderParameterContext();
    renderRuleFilter();
    renderAllGrids();
    renderEvaluationForm();
    refreshListItemsGrid();
    refreshCurrentPageRemoteGrids();
}

function renderHomeDashboard() {
    if (state.page !== "home") {
        return;
    }

    renderHomeContextSelectors();
    renderHomeParameterGroupSummary();
}

function renderHomeContextSelectors() {
    const userWidget = $("#mockUserSelector").data("kendoDropDownList");
    if (userWidget) {
        userWidget.setDataSource(new kendo.data.DataSource({ data: MOCK_USER_OPTIONS }));
        userWidget.value(resolveMockUserValue());
    }

    const subscriberWidget = $("#mockSubscriberSelector").data("kendoDropDownList");
    if (subscriberWidget) {
        const options = buildMockSubscriberOptions();
        subscriberWidget.setDataSource(new kendo.data.DataSource({ data: options }));
        subscriberWidget.value(resolveMockSubscriberValue(options));
    }
}

function renderHomeParameterGroupSummary() {
    const host = $("#parameterGroupSummary");
    const emptyState = $("#parameterGroupSummaryEmpty");
    if (!host.length) {
        return;
    }

    const items = buildActiveParameterCountsByGroup();
    host.empty();
    emptyState.toggleClass("is-hidden", items.length > 0);

    if (!items.length) {
        return;
    }

    host.html(items.map((item) => `
        <article class="parameter-summary-card">
            <span>${htmlEncode(item.code || "GRUPO")}</span>
            <strong>${htmlEncode(item.name)}</strong>
            <b>${htmlEncode(String(item.activeCount))}</b>
            <small>${item.activeCount === 1 ? "parametro ativo" : "parametros ativos"}</small>
        </article>
    `).join(""));
}

function buildActiveParameterCountsByGroup() {
    const groups = getParameterGroups();
    const groupMap = new Map();

    groups.forEach((group) => {
        groupMap.set(String(group.id), {
            id: group.id,
            code: group.code,
            name: group.name || "Grupo sem nome",
            activeCount: 0,
        });
    });

    state.resources.parameters
        .filter((parameter) => !isParameterDeactivated(parameter))
        .forEach((parameter) => {
            const groupId = parameter.parameterGroupId == null ? "" : String(parameter.parameterGroupId);
            if (!groupMap.has(groupId)) {
                groupMap.set(groupId, {
                    id: groupId,
                    code: groupId ? "GRUPO" : "SEM_GRUPO",
                    name: resolveParameterGroupLabel(parameter),
                    activeCount: 0,
                });
            }

            groupMap.get(groupId).activeCount += 1;
        });

    return Array.from(groupMap.values())
        .sort((left, right) => String(left.name || "").localeCompare(String(right.name || ""), "pt-BR"));
}

function buildMockSubscriberOptions() {
    const subscribers = getSubscribers();
    if (subscribers.length) {
        return subscribers.map((item) => ({
            value: "subscriber:" + item.id,
            label: (item.code ? item.code + " | " : "") + item.name,
        }));
    }

    return getSystemTenants().map((item) => ({
        value: "tenant:" + item.id,
        label: (item.customCode ? item.customCode + " | " : "") + item.name,
    }));
}

function resolveMockUserValue() {
    const storedValue = readLocalStorageValue(MOCK_CURRENT_USER_STORAGE_KEY);
    return MOCK_USER_OPTIONS.some((item) => item.value === storedValue)
        ? storedValue
        : MOCK_USER_OPTIONS[0].value;
}

function resolveMockSubscriberValue(options) {
    const storedValue = readLocalStorageValue(MOCK_CURRENT_SUBSCRIBER_STORAGE_KEY);
    if (options.some((item) => item.value === storedValue)) {
        return storedValue;
    }

    return options.length ? options[0].value : "";
}

function persistMockSelection(key, value) {
    try {
        window.localStorage.setItem(key, value || "");
    } catch (error) {
        console.warn(error);
    }
}

function readLocalStorageValue(key) {
    try {
        return window.localStorage.getItem(key) || "";
    } catch (error) {
        console.warn(error);
        return "";
    }
}

function ensureCurrentParameterStillExists() {
    if (!state.resources.parameters.length) {
        return;
    }

    const selectableParameters = getSelectableParameters();
    if (state.currentParameterId == null) {
        if (selectableParameters.length) {
            state.currentParameterId = Number(selectableParameters[0].id);
            persistActiveParameter();
        }
        return;
    }

    if (!selectableParameters.some((item) => Number(item.id) === Number(state.currentParameterId))) {
        state.currentParameterId = selectableParameters.length ? Number(selectableParameters[0].id) : null;
        persistActiveParameter();
    }
}

function renderParameterSelector() {
    const widget = $("#parameterSelector").data("kendoDropDownList");
    if (!widget) {
        return;
    }

    widget.setDataSource(new kendo.data.DataSource({
        data: buildParameterSelectorItems(),
        group: { field: "groupLabel" },
    }));
    widget.value(state.currentParameterId != null ? String(state.currentParameterId) : "");

    if ($("#showDeactivatedParametersInput").length) {
        $("#showDeactivatedParametersInput").prop("checked", Boolean(state.parameterFilters.showDeactivated));
    }
}

function renderParameterContext() {
    const parameter = getCurrentParameter();
    if (!parameter) {
        if (state.resources.parameters.length && !state.parameterFilters.showDeactivated && !getSelectableParameters().length) {
            $("#parameterContextMessage").text("Todos os parametros visiveis estao desativados. Marque a opcao para mostrar parametros desativados no combo.");
            return;
        }

        $("#parameterContextMessage").text("Cadastre um parametro para isolar condicoes, resultados, regras e avaliacao. Listas, repositorios e fontes ficam na tela de cadastros gerais.");
        return;
    }

    const details = [parameter.code];
    if (resolveParameterGroupLabel(parameter) !== "Sem grupo") {
        details.push("grupo: " + resolveParameterGroupLabel(parameter));
    }
    if (parameter.deactivationDate) {
        details.push(isParameterDeactivated(parameter) ? "desativado em: " + formatDate(parameter.deactivationDate) : "desativacao prevista: " + formatDate(parameter.deactivationDate));
    }

    const description = trimText(parameter.description);
    $("#parameterContextMessage").text(
        description
            ? details.join(" | ") + " - " + description + " | listas, repositorios e fontes sao globais na tela de cadastros gerais"
            : details.join(" | ") + " | contexto ativo para os grupos desta tela. Listas, repositorios e fontes ficam na tela de cadastros gerais."
    );
}

function renderAllGrids() {
    if (state.page !== "parameter") {
        setGridData("parametersGrid", getParameterGridItems());
    }
    setGridData("parameterGroupsGrid", getParameterGroups());
    if (state.page !== "condition") {
        setGridData("conditionsGrid", state.page === "condition" ? getGeneralCrudListItems("condition") : getConditions());
    }
    setGridData("optionListsGrid", getOptionLists().map((item) => Object.assign({}, item, { itemCount: getOptionListItemsByList(item.id).length })));
    setGridData("resultFieldsGrid", state.page === "result-field" ? getGeneralCrudListItems("resultField") : getResultFields());
    setGridData("outcomesGrid", getOutcomes());
    setGridData("validationRulesGrid", getValidationRules());
    setGridData("rulesGrid", getRules());
    setGridData("evaluationHistoryGrid", getEvaluations());
    setGridData("databaseRepositoriesGrid", getDatabaseRepositories());
    setGridData("apiRepositoriesGrid", getApiRepositories());
    setGridData("dataSourcesGrid", getDataSources());
    if (state.page === "option-list-item") {
        setGridData("optionListItemsGrid", getGeneralCrudListItems("optionListItem"));
    }
    setGridData("subscribersGrid", getSubscribers());
    setGridData("subscriberConnectionsGrid", getSubscriberConnections());
    setGridData("synchronizationPoliciesGrid", getSynchronizationPolicies());
    setGridData("synchronizationPendingsGrid", getSynchronizationPendings());
}

function setGridData(gridId, items) {
    const dataSource = state.dataSources[gridId];
    if (!dataSource) {
        return;
    }

    dataSource.data(items || []);
}

function refreshCurrentPageRemoteGrids(options = {}) {
    if (state.page === "parameter") {
        refreshRemoteGrid("parametersGrid", options);
        return;
    }

    if (state.page === "condition") {
        refreshRemoteGrid("conditionsGrid", options);
    }
}

function refreshRemoteGrid(gridId, options = {}) {
    const grid = state.grids[gridId];
    if (!grid || !grid.dataSource || !grid.dataSource.options || !grid.dataSource.options.serverPaging) {
        return;
    }

    const signature = buildRemoteGridSignature(gridId);
    if (!options.force && state.remoteGridSignatures[gridId] === signature) {
        return;
    }

    state.remoteGridSignatures[gridId] = signature;
    if (options.resetPage !== false) {
        grid.dataSource.page(1);
        return;
    }

    grid.dataSource.read();
}

function buildRemoteGridSignature(gridId) {
    switch (gridId) {
        case "parametersGrid":
            return "showDeactivated:" + (state.parameterFilters.showDeactivated ? "1" : "0");
        case "conditionsGrid":
            return "parameter:" + String(state.currentParameterId || "");
        default:
            return "";
    }
}

function refreshListItemsGrid() {
    if (state.page === "option-list-item") {
        setGridData("optionListItemsGrid", getGeneralCrudListItems("optionListItem"));
        return;
    }

    if (!state.listItemsContext.listId) {
        setGridData("optionListItemsGrid", []);
        return;
    }

    setGridData("optionListItemsGrid", getOptionListItemsByList(state.listItemsContext.listId));
}

function getCurrentParameter() {
    return state.resources.parameters.find((item) => Number(item.id) === Number(state.currentParameterId)) || null;
}

function getAllParameters() {
    return [...state.resources.parameters].sort(compareParametersForSelector);
}

function getParameterGridItems() {
    const items = state.parameterFilters.showDeactivated ? [...state.resources.parameters] : getSelectableParameters();
    return items.sort(compareParametersForSelector);
}

function buildParameterChildCatalogMenu(parameter) {
    const parameterId = Number(parameter && parameter.id);
    const options = PARAMETER_CHILD_CATALOGS.map((item) => `<option value="${htmlEncode(item.value)}">${htmlEncode(item.label)}</option>`).join("");

    return `
        <div class="grid-inline-menu">
            <select class="parameter-child-menu" data-parameter-id="${parameterId}">
                <option value="">Abrir cadastro...</option>
                ${options}
            </select>
        </div>
    `;
}

function bindParameterGridChildMenus() {
    const grid = state.grids.parametersGrid;
    if (!grid || !grid.tbody) {
        return;
    }

    grid.tbody.off("change.parameter-child-menu").on("change.parameter-child-menu", ".parameter-child-menu", function handleParameterChildMenuChange() {
        const action = String($(this).val() || "");
        const parameterId = Number($(this).attr("data-parameter-id"));
        $(this).val("");

        if (!action || !parameterId) {
            return;
        }

        const parameter = state.resources.parameters.find((item) => Number(item.id) === parameterId);
        if (!parameter) {
            notify("Parametro nao encontrado para abrir o cadastro vinculado.", "warning");
            return;
        }

        openParameterChildCatalog(action, parameter);
    });
}

function openParameterChildCatalog(action, parameter) {
    const target = PARAMETER_CHILD_CATALOGS.find((item) => item.value === action);
    if (!target || !parameter) {
        return;
    }

    state.currentParameterId = Number(parameter.id);
    persistActiveParameter();
    window.location.href = buildPageUrl(target.path);
}

function getParameterGroups() {
    return [...state.resources.parameterGroups].sort(sortByName);
}

function getSubscribers() {
    return [...state.resources.subscribers].sort(sortByName);
}

function getSystemTenants() {
    return [...state.resources.systemTenants].sort(sortByName);
}

function getSubscriberConnections() {
    return [...state.resources.subscriberConnections].sort((left, right) => {
        const subscriberComparison = resolveSubscriberName(left.subscriberId).localeCompare(resolveSubscriberName(right.subscriberId), "pt-BR");
        return subscriberComparison !== 0 ? subscriberComparison : sortByName(left, right);
    });
}

function getSynchronizationPolicies() {
    return [...state.resources.synchronizationPolicies].sort((left, right) => {
        const tableComparison = getSyncTargetTableLabel(left.targetTable).localeCompare(getSyncTargetTableLabel(right.targetTable), "pt-BR");
        return tableComparison !== 0 ? tableComparison : getSyncPolicyModeLabel(left.mode).localeCompare(getSyncPolicyModeLabel(right.mode), "pt-BR");
    });
}

function getSynchronizationPendings() {
    return [...state.resources.synchronizationPendings].sort((left, right) => compareDateDesc(left.createdAt, right.createdAt));
}

function buildParameterSelectorItems() {
    return getSelectableParameters()
        .map((item) => Object.assign({}, item, {
            groupLabel: resolveParameterGroupLabel(item),
            name: buildParameterSelectorLabel(item),
        }))
        .sort(compareParametersForSelector);
}

function getSelectableParameters() {
    return [...state.resources.parameters].filter((item) => state.parameterFilters.showDeactivated || !isParameterDeactivated(item));
}

function resolveParameterGroupLabel(parameter) {
    const groupName = trimText(parameter && parameter.groupName) || resolveParameterGroupName(parameter && parameter.parameterGroupId);
    return groupName || "Sem grupo";
}

function resolveParameterGroupName(id) {
    const parameterGroup = state.resources.parameterGroups.find((item) => Number(item.id) === Number(id));
    return parameterGroup ? trimText(parameterGroup.name) : "";
}

function buildParameterSelectorLabel(parameter) {
    const name = trimText(parameter && parameter.name) || "Parametro";
    return isParameterDeactivated(parameter) ? name + " (desativado)" : name;
}

function compareParametersForSelector(left, right) {
    return resolveParameterGroupLabel(left).localeCompare(resolveParameterGroupLabel(right), "pt-BR")
        || sortByName(left, right)
        || String(left.code || "").localeCompare(String(right.code || ""), "pt-BR");
}

function isParameterDeactivated(parameter) {
    const normalizedDate = normalizeDateOnly(parameter && parameter.deactivationDate);
    if (!normalizedDate) {
        return false;
    }

    const today = new Date();
    today.setHours(0, 0, 0, 0);

    return normalizedDate.getTime() <= today.getTime();
}

function getConditions() {
    return state.resources.conditions.filter((item) => Number(item.parameterId) === Number(state.currentParameterId));
}

function getResultFields() {
    return state.resources.resultFields.filter((item) => Number(item.parameterId) === Number(state.currentParameterId));
}

function getOutcomes() {
    return state.resources.outcomes.filter((item) => Number(item.parameterId) === Number(state.currentParameterId));
}

function getValidationRules() {
    return state.resources.validationRules.filter((item) => Number(item.parameterId) === Number(state.currentParameterId)).sort(sortByName);
}

function getRules() {
    const conditions = getConditions();
    const filtered = state.resources.rules
        .filter((item) => Number(item.parameterId) === Number(state.currentParameterId))
        .filter((item) => isRuleVisibleWithCurrentFilters(item, conditions));

    return filtered.sort(compareRulesByPriority);
}

function getEvaluations() {
    return state.resources.evaluations.filter((item) => Number(item.parameterId) === Number(state.currentParameterId)).sort((left, right) => compareDateDesc(left.matchedAt, right.matchedAt));
}

function getConditionsByParameter(parameterId) {
    return state.resources.conditions
        .filter((item) => Number(item.parameterId) === Number(parameterId))
        .sort(sortByName);
}

function getResultFieldsByParameter(parameterId) {
    return state.resources.resultFields
        .filter((item) => Number(item.parameterId) === Number(parameterId))
        .sort(sortByName);
}

function getOutcomesByParameter(parameterId) {
    return state.resources.outcomes
        .filter((item) => Number(item.parameterId) === Number(parameterId))
        .sort(sortByName);
}

function getRulesByParameter(parameterId) {
    return state.resources.rules
        .filter((item) => Number(item.parameterId) === Number(parameterId))
        .sort(compareRulesByPriority);
}

function getRuleLookupRows(parameterId) {
    const conditions = getConditionsByParameter(parameterId);
    const outcomesById = new Map(getOutcomesByParameter(parameterId).map((item) => [Number(item.id), item]));
    const resultFields = getResultFieldsByParameter(parameterId);

    return getRulesByParameter(parameterId).map((rule) => {
        const outcome = outcomesById.get(Number(rule.outcomeId));
        const row = {
            id: Number(rule.id),
            name: rule.name,
            clausesSummary: buildClauseSummaryWithConditions(rule.clauses, conditions),
            outcomeName: outcome ? outcome.name : "Combinacao nao vinculada",
            consideredPriority: resolveRuleConsideredPriority(rule),
            calculatedPriority: resolveRuleCalculatedPriority(rule),
            validityLabel: buildRuleValidityLabel(rule),
        };

        resultFields.forEach((resultField) => {
            const resultValue = outcome && Array.isArray(outcome.resultValues)
                ? outcome.resultValues.find((item) => Number(item.resultFieldId) === Number(resultField.id))
                : null;

            row[buildRuleLookupResultFieldKey(resultField.id)] = resultValue
                ? formatTypedOutputValue(normalizeInputValueByType(resultField.fieldType, resultValue.value))
                : "-";
        });

        return row;
    });
}

function getFilteredRuleLookupRows(parameterId, searchTerm) {
    return getRuleLookupRows(parameterId).filter((row) => matchesRuleLookupSearch(row, searchTerm));
}

function buildRuleLookupColumns(parameterId) {
    const resultFieldColumns = getResultFieldsByParameter(parameterId).map((resultField) => ({
        field: buildRuleLookupResultFieldKey(resultField.id),
        title: resultField.name,
        width: 180,
        template: (item) => htmlEncode(item[buildRuleLookupResultFieldKey(resultField.id)] || "-"),
    }));

    return [
        { field: "name", title: "Regra", width: 220 },
        { field: "clausesSummary", title: "Clausulas", width: 320, template: (item) => htmlEncode(item.clausesSummary || "-") },
        { field: "outcomeName", title: "Combinacao", width: 220, template: (item) => htmlEncode(item.outcomeName || "-") },
        ...resultFieldColumns,
        { field: "consideredPriority", title: "Prioridade", width: 110 },
        { field: "validityLabel", title: "Vigencia", width: 220, template: (item) => htmlEncode(item.validityLabel || "-") },
    ];
}

function buildRuleLookupResultFieldKey(resultFieldId) {
    return "resultField_" + String(resultFieldId);
}

function openRuleLookupWindow(field, selectedRuleId) {
    const referencedParameterId = readInteger(field && field.referencedParameterId, null);
    if (!referencedParameterId) {
        throw new Error("Selecione o parametro referenciado na condicao antes de buscar uma regra.");
    }

    return new Promise((resolve) => {
        state.ruleLookupContext = {
            resolve,
            referencedParameterId,
            selectedRuleId: readInteger(selectedRuleId, null),
            searchTerm: "",
        };
        renderRuleLookupWindow();
        state.windows.ruleLookup.center().open();
    });
}

function renderRuleLookupWindow() {
    const context = state.ruleLookupContext;
    const searchWidget = $("#ruleLookupSearchInput").data("kendoTextBox");
    const clearButton = $("#clearRuleLookupSearchButton").data("kendoButton");

    if (searchWidget) {
        searchWidget.value(context ? context.searchTerm || "" : "");
        if (typeof searchWidget.enable === "function") {
            searchWidget.enable(Boolean(context));
        }
    }

    if (clearButton) {
        clearButton.enable(Boolean(context && trimText(context.searchTerm)));
    }

    if (!context) {
        return;
    }

    const parameter = state.resources.parameters.find((item) => Number(item.id) === Number(context.referencedParameterId));
    const searchTerm = trimText(context.searchTerm);
    const rows = getFilteredRuleLookupRows(context.referencedParameterId, searchTerm);
    const columns = buildRuleLookupColumns(context.referencedParameterId);

    $("#ruleLookupWindowTitle").text(parameter ? parameter.name : "Parametro referenciado");
    if (!rows.length) {
        $("#ruleLookupWindowSubtitle").text(
            searchTerm
                ? 'Nenhuma regra encontrada para a busca "' + searchTerm + '".'
                : "Nenhuma regra foi cadastrada neste parametro ainda."
        );
    } else if (searchTerm) {
        $("#ruleLookupWindowSubtitle").text('Exibindo ' + rows.length + ' regra(s) para a busca "' + searchTerm + '".');
    } else {
        $("#ruleLookupWindowSubtitle").text("Selecione uma regra do parametro referenciado para preencher este campo.");
    }

    const gridElement = $("#ruleLookupGrid");
    const existingGrid = gridElement.data("kendoGrid");
    if (existingGrid) {
        existingGrid.destroy();
        gridElement.empty();
    }

    gridElement.kendoGrid({
        dataSource: new kendo.data.DataSource({ data: rows, pageSize: 8 }),
        height: 420,
        sortable: true,
        pageable: true,
        resizable: true,
        selectable: "row",
        noRecords: {
            template: searchTerm
                ? 'Nenhuma regra corresponde a busca "' + htmlEncode(searchTerm) + '".'
                : "Nenhuma regra cadastrada no parametro referenciado.",
        },
        columns,
        dataBound: () => {
            const grid = $("#ruleLookupGrid").data("kendoGrid");
            if (!grid) {
                return;
            }

            if (state.ruleLookupContext && state.ruleLookupContext.selectedRuleId != null) {
                const rowsElements = grid.tbody.find("tr");
                rowsElements.each((_, element) => {
                    const item = grid.dataItem(element);
                    if (item && Number(item.id) === Number(state.ruleLookupContext.selectedRuleId)) {
                        grid.select(element);
                    }
                });
            }

            grid.tbody.off(".ruleLookup");
            grid.tbody.on("dblclick.ruleLookup", "tr", () => confirmRuleLookupSelection());
        },
    });

    state.grids.ruleLookupGrid = $("#ruleLookupGrid").data("kendoGrid");
}

function confirmRuleLookupSelection() {
    const grid = state.grids.ruleLookupGrid;
    if (!grid) {
        return;
    }

    const selection = grid.select();
    if (!selection || !selection.length) {
        notify("Selecione uma regra no browse.", "warning");
        return;
    }

    const item = grid.dataItem(selection);
    finalizeRuleLookupWindow(item ? (item.toJSON ? item.toJSON() : item) : null);
}

function finalizeRuleLookupWindow(selection) {
    const context = state.ruleLookupContext;
    state.ruleLookupContext = null;
    if (state.windows.ruleLookup) {
        state.windows.ruleLookup.close();
    }

    if (context && typeof context.resolve === "function") {
        context.resolve(selection || null);
    }
}

function getOptionLists() {
    return [...state.resources.optionLists].sort(sortByName);
}

function getOptionListItemsByList(optionListId) {
    return state.resources.optionListItems
        .filter((item) => Number(item.optionListId) === Number(optionListId))
        .sort((left, right) => Number(left.sortOrder || 0) - Number(right.sortOrder || 0) || sortByName(left, right));
}

function getDatabaseRepositories() {
    return [...state.resources.databaseRepositories].sort(sortByName);
}

function getApiRepositories() {
    return [...state.resources.apiRepositories].sort(sortByName);
}

function getDataSources() {
    return [...state.resources.dataSources].sort(sortByName);
}

function setRuleSearchTerm(value) {
    state.ruleFilters.searchTerm = trimText(value);
    sanitizeRuleFilterState();
    renderRuleFilter();
    setGridData("rulesGrid", getRules());
}

function setRuleGenericConditionFilter(value) {
    const normalized = value == null || value === "" ? null : Number(value);
    state.ruleFilters.genericConditionId = Number.isFinite(normalized) ? normalized : null;
    sanitizeRuleFilterState();
    renderRuleFilter();
    setGridData("rulesGrid", getRules());
}

function setRuleLookupSearchTerm(value) {
    if (!state.ruleLookupContext) {
        return;
    }

    state.ruleLookupContext.searchTerm = trimText(value);
    renderRuleLookupWindow();
}

function sanitizeRuleFilterState() {
    state.ruleFilters.searchTerm = trimText(state.ruleFilters.searchTerm);
    const selectedConditionId = Number(state.ruleFilters.genericConditionId);
    if (!Number.isFinite(selectedConditionId) || selectedConditionId <= 0) {
        state.ruleFilters.genericConditionId = null;
        return;
    }

    if (!getConditions().some((item) => Number(item.id) === selectedConditionId)) {
        state.ruleFilters.genericConditionId = null;
    }
}

function renderRuleFilter() {
    const searchWidget = $("#ruleSearchInput").data("kendoTextBox");
    const widget = $("#ruleGenericConditionFilter").data("kendoDropDownList");
    const summary = $("#ruleFilterSummary");
    const clearSearchButton = $("#clearRuleSearchButton").data("kendoButton");
    const clearButton = $("#clearRuleGenericConditionFilterButton").data("kendoButton");
    if (!searchWidget && !widget && !summary.length) {
        return;
    }

    const parameter = getCurrentParameter();
    const conditions = getConditions().map((item) => ({ id: item.id, name: item.name })).sort(sortByName);
    const selectedConditionId = state.ruleFilters.genericConditionId;
    const selectedCondition = conditions.find((item) => Number(item.id) === Number(selectedConditionId)) || null;
    const searchTerm = trimText(state.ruleFilters.searchTerm);

    if (searchWidget) {
        searchWidget.value(searchTerm);
        if (typeof searchWidget.enable === "function") {
            searchWidget.enable(Boolean(parameter));
        }
    }

    if (widget) {
        widget.setDataSource(new kendo.data.DataSource({ data: conditions }));
        widget.value(selectedConditionId != null ? String(selectedConditionId) : "");
        widget.enable(Boolean(parameter) && conditions.length > 0);
    }

    if (clearSearchButton) {
        clearSearchButton.enable(Boolean(searchTerm));
    }

    if (clearButton) {
        clearButton.enable(Boolean(selectedCondition));
    }

    if (!summary.length) {
        return;
    }

    if (!parameter) {
        summary.text("Selecione um parametro para filtrar regras genericas por condicao.");
        return;
    }

    if (!conditions.length) {
        summary.text("Cadastre condicoes neste parametro para poder localizar regras genericas.");
        return;
    }

    if (!selectedCondition) {
        summary.text(
            searchTerm
                ? 'Exibindo regras filtradas pela busca "' + searchTerm + '".'
                : "Exibindo todas as regras do parametro."
        );
        return;
    }

    summary.text(
        'Exibindo apenas regras que nao possuem a condicao "' + selectedCondition.name + '" nas clausulas.'
        + (searchTerm ? ' Busca atual: "' + searchTerm + '".' : "")
    );
}

function isRuleVisibleWithCurrentFilters(rule, conditions) {
    return isRuleVisibleWithCurrentGenericFilter(rule) && isRuleVisibleWithCurrentSearch(rule, conditions);
}

function isRuleVisibleWithCurrentGenericFilter(rule) {
    const conditionId = Number(state.ruleFilters.genericConditionId);
    if (!Number.isFinite(conditionId) || conditionId <= 0) {
        return true;
    }

    const clauses = Array.isArray(rule && rule.clauses) ? rule.clauses : [];
    return !clauses.some((clause) => Number(clause.conditionId) === conditionId);
}

function isRuleVisibleWithCurrentSearch(rule, conditions) {
    return matchesCaseInsensitiveSearch(state.ruleFilters.searchTerm, [
        rule && rule.name,
        rule && rule.description,
        resolveOutcomeName(rule ? rule.outcomeId : null),
        buildClauseSummaryWithConditions(rule && rule.clauses, conditions),
        buildRuleValidityLabel(rule),
        formatManualPriority(rule ? rule.priority : null),
        resolveRuleCalculatedPriority(rule),
        resolveRuleConsideredPriority(rule),
    ]);
}

function matchesRuleLookupSearch(row, searchTerm) {
    const values = [
        row && row.name,
        row && row.clausesSummary,
        row && row.outcomeName,
        row && row.validityLabel,
        row && row.consideredPriority,
        row && row.calculatedPriority,
    ];

    Object.keys(row || {}).forEach((key) => {
        if (key.indexOf("resultField_") === 0) {
            values.push(row[key]);
        }
    });

    return matchesCaseInsensitiveSearch(searchTerm, values);
}

function requireCurrentParameter(tabIndex) {
    const parameter = getCurrentParameter();
    if (parameter) {
        return parameter;
    }

    notify("Cadastre ou selecione um parametro antes de continuar.", "warning");
    if (state.tabStrip && typeof tabIndex === "number") {
        state.tabStrip.select(tabIndex);
    }
    return null;
}

function getSelectedGridItem(gridId) {
    const grid = state.grids[gridId];
    if (!grid) {
        return null;
    }

    const selection = grid.select();
    if (!selection || !selection.length) {
        return null;
    }

    const item = grid.dataItem(selection);
    return item ? (item.toJSON ? item.toJSON() : item) : null;
}

function requireSelectedGridItem(gridId, message) {
    const item = getSelectedGridItem(gridId);
    if (!item) {
        notify(message, "warning");
        return null;
    }

    return item;
}

async function refreshAllData() {
    const currentPage = getCurrentPageMode();
    const loadersByResource = buildResourceLoadersForPage(currentPage);
    const resourceKeys = Object.keys(loadersByResource);
    const loaders = resourceKeys.map((key) => loadersByResource[key]);
    const batchSize = currentPage === "parameter" ? 4 : loaders.length;

    const loadedResources = await runPromiseLoadersInBatches(loaders, batchSize);
    const nextResources = {
        parameterGroups: [],
        parameters: [],
        conditions: [],
        resultFields: [],
        outcomes: [],
        validationRules: [],
        rules: [],
        evaluations: [],
        optionLists: [],
        optionListItems: [],
        databaseRepositories: [],
        apiRepositories: [],
        dataSources: [],
        systemSettings: [],
        systemTenants: [],
        subscribers: [],
        subscriberConnections: [],
        synchronizationPolicies: [],
        synchronizationPendings: [],
    };

    resourceKeys.forEach((key, index) => {
        nextResources[key] = loadedResources[index];
    });

    Object.assign(state.resources, nextResources);

    populateSynchronizationForms();

    hideApiRequestError();
}

async function runPromiseLoadersInBatches(loaders, batchSize) {
    const results = [];
    const safeBatchSize = Math.max(1, Number(batchSize) || loaders.length || 1);

    for (let index = 0; index < loaders.length; index += safeBatchSize) {
        const batch = loaders.slice(index, index + safeBatchSize).map((loader) => loader());
        const batchResults = await Promise.all(batch);
        results.push(...batchResults);
    }

    return results;
}

function shouldLoadRulesResource(pageMode = getCurrentPageMode()) {
    return !isParameterCatalogPage(pageMode);
}

function shouldLoadEvaluationsResource(pageMode = getCurrentPageMode()) {
    return !isParameterCatalogPage(pageMode);
}

function buildResourceLoadersForPage(pageMode) {
    if (pageMode === "home") {
        return {
            parameterGroups: () => state.api.listParameterGroups(),
            parameters: () => state.api.listParameters(),
            systemTenants: () => state.api.listSystemTenants(),
            subscribers: () => state.api.listSubscribers(),
        };
    }

    if (pageMode === "parameter") {
        return {
            parameterGroups: () => state.api.listParameterGroups(),
        };
    }

    if (pageMode === "parameter-form") {
        return {
            parameterGroups: () => state.api.listParameterGroups(),
            parameters: () => state.api.listParameters(),
        };
    }

    if (pageMode === "parameter-group") {
        return {
            parameterGroups: () => state.api.listParameterGroups(),
        };
    }

    if (pageMode === "parameter-group-form") {
        return {
            parameterGroups: () => state.api.listParameterGroups(),
        };
    }

    if (pageMode === "condition") {
        return {
            parameterGroups: () => state.api.listParameterGroups(),
            parameters: () => state.api.listParameters(),
        };
    }

    if (pageMode === "condition-form") {
        return {
            parameterGroups: () => state.api.listParameterGroups(),
            parameters: () => state.api.listParameters(),
            conditions: () => state.api.listConditions({ parameterId: state.currentParameterId }),
            optionLists: () => state.api.listOptionLists(),
            dataSources: () => state.api.listDataSources(),
        };
    }

    if (["result-field", "result-field-form"].includes(pageMode)) {
        return {
            parameterGroups: () => state.api.listParameterGroups(),
            parameters: () => state.api.listParameters(),
            resultFields: () => state.api.listResultFields(),
            optionLists: () => state.api.listOptionLists(),
            dataSources: () => state.api.listDataSources(),
        };
    }

    if (["outcome", "outcome-form"].includes(pageMode)) {
        return {
            parameterGroups: () => state.api.listParameterGroups(),
            parameters: () => state.api.listParameters(),
            resultFields: () => state.api.listResultFields(),
            outcomes: () => state.api.listOutcomes(),
        };
    }

    if (["validation-rule", "validation-rule-form"].includes(pageMode)) {
        return {
            parameterGroups: () => state.api.listParameterGroups(),
            parameters: () => state.api.listParameters(),
            conditions: () => state.api.listConditions(),
            resultFields: () => state.api.listResultFields(),
            validationRules: () => state.api.listValidationRules(),
        };
    }

    if (["rule", "rule-form"].includes(pageMode)) {
        return {
            parameterGroups: () => state.api.listParameterGroups(),
            parameters: () => state.api.listParameters(),
            conditions: () => state.api.listConditions(),
            outcomes: () => state.api.listOutcomes(),
            rules: () => state.api.listRules(),
        };
    }

    if (pageMode === "evaluation") {
        return {
            parameterGroups: () => state.api.listParameterGroups(),
            parameters: () => state.api.listParameters(),
            conditions: () => state.api.listConditions(),
            resultFields: () => state.api.listResultFields(),
            outcomes: () => state.api.listOutcomes(),
            rules: () => state.api.listRules(),
            evaluations: () => state.api.listEvaluations(),
            validationRules: () => state.api.listValidationRules(),
            optionLists: () => state.api.listOptionLists(),
            optionListItems: () => state.api.listOptionListItems(),
            dataSources: () => state.api.listDataSources(),
        };
    }

    return {
        parameterGroups: () => state.api.listParameterGroups(),
        parameters: () => state.api.listParameters(),
        conditions: () => state.api.listConditions(),
        resultFields: () => state.api.listResultFields(),
        outcomes: () => state.api.listOutcomes(),
        validationRules: () => state.api.listValidationRules(),
        rules: () => shouldLoadRulesResource(pageMode) ? state.api.listRules() : Promise.resolve([]),
        evaluations: () => shouldLoadEvaluationsResource(pageMode) ? state.api.listEvaluations() : Promise.resolve([]),
        optionLists: () => state.api.listOptionLists(),
        optionListItems: () => state.api.listOptionListItems(),
        databaseRepositories: () => state.api.listDatabaseRepositories(),
        apiRepositories: () => state.api.listApiRepositories(),
        dataSources: () => state.api.listDataSources(),
        systemSettings: () => state.api.listSystemSettings(),
        systemTenants: () => state.api.listSystemTenants(),
        subscribers: () => state.api.listSubscribers(),
        subscriberConnections: () => state.api.listSubscriberConnections(),
        synchronizationPolicies: () => state.api.listSynchronizationPolicies(),
        synchronizationPendings: () => state.api.listSynchronizationPendings(),
    };
}

async function refreshSystemSettingsResource() {
    state.resources.systemSettings = await state.api.listSystemSettings();
}

async function refreshParameterGroupsResource(options = {}) {
    state.resources.parameterGroups = await state.api.listParameterGroups();
    if (options.rerender) {
        renderApplication();
    }
}

async function refreshEvaluationHistory() {
    state.resources.evaluations = await state.api.listEvaluations();
    setGridData("evaluationHistoryGrid", getEvaluations());
}

async function refreshAndRender(successMessage) {
    await withGlobalPageLoading("Atualizando dados da tela. Aguarde.", async () => {
        await refreshAllData();
        renderApplication();
        refreshCurrentPageRemoteGrids({ force: true, resetPage: false });
    });
    if (successMessage) {
        notify(successMessage, "success");
    }
}

async function openParameterEditor(parameter) {
    if (parameter === null) {
        return;
    }

    await refreshParameterGroupsResource({ rerender: state.page === "parameter" });

    openGenericEditor({
        title: parameter ? "Editar parametro" : "Novo parametro",
        initialValue: parameter || { code: "", name: "", parameterType: "", parameterGroupId: null, ruleLookupCacheEnabled: true, deactivationDate: null, description: "" },
        fields: [
            { name: "code", label: "Codigo", type: "text", required: true },
            { name: "name", label: "Nome", type: "text", required: true },
            { name: "parameterType", label: "Tipo", type: "text", helpText: "Usado para filtros de sincronizacao por tipo de parametro." },
            { name: "parameterGroupId", label: "Grupo", type: "select", options: () => getParameterGroups().map((item) => ({ value: item.id, label: item.name })), optionLabel: "Sem grupo", helpText: "Selecione um grupo cadastrado na pagina de grupos de parametros." },
            { name: "ruleLookupCacheEnabled", label: "Cache de busca ativo", type: "checkbox", defaultValue: true, helpText: "Desative temporariamente se houver suspeita de cache vencido incorretamente." },
            { name: "deactivationDate", label: "Data de desativacao", type: "date", helpText: "Campo de agenda para futura desativacao do parametro." },
            { name: "description", label: "Descricao", type: "textarea", width: "full", rows: 4 },
        ],
        onSubmit: async (values) => {
            const payload = {
                code: normalizeCode(values.code || values.name),
                name: trimText(values.name),
                parameterType: trimNullableText(values.parameterType),
                parameterGroup: values.parameterGroupId ? buildResourceIri(runtimeConfig.apiBaseUrl, "parameter_groups", values.parameterGroupId) : null,
                ruleLookupCacheEnabled: Boolean(values.ruleLookupCacheEnabled),
                deactivationDate: values.deactivationDate instanceof Date && !Number.isNaN(values.deactivationDate.getTime())
                    ? kendo.toString(values.deactivationDate, "yyyy-MM-dd")
                    : null,
                description: trimNullableText(values.description),
            };

            if (parameter) {
                await state.api.updateParameter(parameter.id, payload);
                await refreshAndRender("Parametro atualizado.");
            } else {
                const created = await state.api.createParameter(payload);
                await refreshAllData();
                state.currentParameterId = Number(created.id);
                persistActiveParameter();
                renderApplication();
                notify("Parametro criado.", "success");
            }
        },
    });
}

function parameterFields() {
    return [
        { name: "code", label: "Codigo", type: "text", required: true },
        { name: "name", label: "Nome", type: "text", required: true },
        { name: "parameterType", label: "Tipo", type: "text", helpText: "Usado para filtros de sincronizacao por tipo de parametro." },
        { name: "parameterGroupId", label: "Grupo", type: "select", options: () => getParameterGroups().map((item) => ({ value: item.id, label: item.name })), optionLabel: "Sem grupo", helpText: "Selecione um grupo cadastrado na pagina de grupos de parametros." },
        { name: "ruleLookupCacheEnabled", label: "Cache de busca ativo", type: "checkbox", defaultValue: true, helpText: "Desative temporariamente se houver suspeita de cache vencido incorretamente." },
        { name: "deactivationDate", label: "Data de desativacao", type: "date", helpText: "Campo de agenda para futura desativacao do parametro." },
        { name: "description", label: "Descricao", type: "textarea", width: "full", rows: 4 },
    ];
}

async function saveParameterFromValues(parameter, values) {
    const payload = {
        code: normalizeCode(values.code || values.name),
        name: trimText(values.name),
        parameterType: trimNullableText(values.parameterType),
        parameterGroup: values.parameterGroupId ? buildResourceIri(runtimeConfig.apiBaseUrl, "parameter_groups", values.parameterGroupId) : null,
        ruleLookupCacheEnabled: Boolean(values.ruleLookupCacheEnabled),
        deactivationDate: values.deactivationDate instanceof Date && !Number.isNaN(values.deactivationDate.getTime())
            ? kendo.toString(values.deactivationDate, "yyyy-MM-dd")
            : null,
        description: trimNullableText(values.description),
    };

    if (parameter) {
        const updated = await state.api.updateParameter(parameter.id, payload);
        state.currentParameterId = Number(updated.id || parameter.id);
        persistActiveParameter();
        return updated;
    }

    const created = await state.api.createParameter(payload);
    state.currentParameterId = Number(created.id);
    persistActiveParameter();
    return created;
}

async function deleteParameter(parameter) {
    if (!parameter) {
        return false;
    }

    if (!window.confirm('Excluir o parametro "' + parameter.name + '"?')) {
        return false;
    }

    await state.api.deleteParameter(parameter.id);
    if (Number(state.currentParameterId) === Number(parameter.id)) {
        state.currentParameterId = null;
        persistActiveParameter();
    }
    await refreshAndRender("Parametro removido.");
    return true;
}

async function openGlobalCacheSettingsEditor() {
    await refreshSystemSettingsResource();

    const setting = getRuleLookupCacheSetting();
    const cacheEnabled = setting ? parseSettingBoolean(setting.value, true) : true;

    openGenericEditor({
        title: "Cache global de busca",
        initialValue: {
            enabled: cacheEnabled,
            description: setting ? setting.description : "Controla globalmente o uso do cache de busca de regras.",
        },
        fields: [
            { name: "enabled", label: "Cache global ativo", type: "checkbox", defaultValue: true, helpText: "Quando desativado, todos os caches ativos sao vencidos e nenhuma busca usa ou grava cache." },
            { name: "description", label: "Descricao", type: "textarea", rows: 3, width: "full" },
        ],
        onSubmit: async (values) => {
            const payload = {
                code: RULE_LOOKUP_CACHE_SETTING_CODE,
                name: "Cache global de busca de regras",
                value: values.enabled ? "true" : "false",
                description: trimNullableText(values.description) || "Controla globalmente o uso do cache de busca de regras.",
            };

            if (setting) {
                await state.api.updateSystemSetting(setting.id, payload);
            } else {
                await state.api.createSystemSetting(payload);
            }

            await refreshSystemSettingsResource();
            notify(values.enabled ? "Cache global habilitado." : "Cache global desabilitado e entradas ativas vencidas.", "success");
        },
    });
}

function getRuleLookupCacheSetting() {
    return getSystemSetting(RULE_LOOKUP_CACHE_SETTING_CODE);
}

async function openTenantSourceSettingsEditor() {
    await refreshSystemSettingsResource();

    const sourceModeSetting = getSystemSetting(TENANT_SOURCE_MODE_SETTING_CODE);
    const fiscalDsnSetting = getSystemSetting(TENANT_FISCAL_DB_DSN_SETTING_CODE);
    const fiscalUserSetting = getSystemSetting(TENANT_FISCAL_DB_USER_SETTING_CODE);
    const fiscalPasswordSetting = getSystemSetting(TENANT_FISCAL_DB_PASSWORD_SETTING_CODE);
    const apiListUrlSetting = getSystemSetting(TENANT_API_LIST_URL_SETTING_CODE);
    const apiFindUrlSetting = getSystemSetting(TENANT_API_FIND_URL_SETTING_CODE);
    const apiHeadersSetting = getSystemSetting(TENANT_API_HEADERS_SETTING_CODE);

    openGenericEditor({
        title: "Origem dos tenants",
        initialValue: {
            sourceMode: sourceModeSetting ? sourceModeSetting.value : "local",
            fiscalDsn: fiscalDsnSetting ? fiscalDsnSetting.value : "",
            fiscalUser: fiscalUserSetting ? fiscalUserSetting.value : "",
            fiscalPassword: fiscalPasswordSetting ? fiscalPasswordSetting.value : "",
            apiListUrl: apiListUrlSetting ? apiListUrlSetting.value : "",
            apiFindUrl: apiFindUrlSetting ? apiFindUrlSetting.value : "",
            apiHeaders: apiHeadersSetting ? apiHeadersSetting.value : "",
        },
        fields: [
            { name: "sourceMode", label: "Origem", type: "select", options: TENANT_SOURCE_MODES, defaultValue: "local", required: true, width: "full" },
            {
                name: "fiscalDsn",
                label: "DSN do banco fiscal",
                width: "full",
                placeholder: "Ex.: postgresql://host:5432/fiscal",
                helpText: "Obrigatorio quando a origem for banco do modulo fiscal.",
                visibleWhen: (values) => values.sourceMode === "fiscal_db",
            },
            {
                name: "fiscalUser",
                label: "Usuario do banco fiscal",
                visibleWhen: (values) => values.sourceMode === "fiscal_db",
            },
            {
                name: "fiscalPassword",
                label: "Senha do banco fiscal",
                type: "password",
                visibleWhen: (values) => values.sourceMode === "fiscal_db",
            },
            {
                name: "apiListUrl",
                label: "URL para listar tenants",
                width: "full",
                placeholder: "Ex.: https://central.exemplo.com/api/tenant_provider/tenants",
                helpText: "Obrigatorio quando a origem for API. Aceita respostas com member, items, data, tenants ou array direto.",
                visibleWhen: (values) => values.sourceMode === "api",
            },
            {
                name: "apiFindUrl",
                label: "URL para buscar tenant por codigo",
                width: "full",
                placeholder: "Ex.: https://central.exemplo.com/api/tenants/{customCode}",
                helpText: "Opcional. Use {customCode} como marcador; se vazio, a busca usa a listagem.",
                visibleWhen: (values) => values.sourceMode === "api",
            },
            {
                name: "apiHeaders",
                label: "Cabecalhos HTTP em JSON",
                type: "textarea",
                rows: 4,
                width: "full",
                placeholder: "{ \"Authorization\": \"Bearer token\" }",
                visibleWhen: (values) => values.sourceMode === "api",
            },
        ],
        onSubmit: async (values) => {
            const sourceMode = String(values.sourceMode || "local");
            if (sourceMode === "fiscal_db" && !trimNullableText(values.fiscalDsn)) {
                throw new Error("Informe o DSN do banco fiscal.");
            }
            if (sourceMode === "api" && !trimNullableText(values.apiListUrl)) {
                throw new Error("Informe a URL para listar tenants.");
            }
            if (trimNullableText(values.apiHeaders)) {
                try {
                    const parsedHeaders = JSON.parse(values.apiHeaders);
                    if (!parsedHeaders || Array.isArray(parsedHeaders) || typeof parsedHeaders !== "object") {
                        throw new Error();
                    }
                } catch (error) {
                    throw new Error("Cabecalhos HTTP devem estar em JSON objeto valido.");
                }
            }

            await saveSystemSetting(TENANT_SOURCE_MODE_SETTING_CODE, "Origem dos tenants", sourceMode, "Define a origem usada pelo combo de tenants: local, fiscal_db ou api.");
            await saveSystemSetting(TENANT_FISCAL_DB_DSN_SETTING_CODE, "DSN do banco fiscal", trimNullableText(values.fiscalDsn) || "", "DSN usado para ler a tabela system_tenant do modulo fiscal.");
            await saveSystemSetting(TENANT_FISCAL_DB_USER_SETTING_CODE, "Usuario do banco fiscal", trimNullableText(values.fiscalUser) || "", "Usuario opcional para conexao ao banco fiscal.");
            await saveSystemSetting(TENANT_FISCAL_DB_PASSWORD_SETTING_CODE, "Senha do banco fiscal", trimNullableText(values.fiscalPassword) || "", "Senha opcional para conexao ao banco fiscal.");
            await saveSystemSetting(TENANT_API_LIST_URL_SETTING_CODE, "URL da API para listar tenants", trimNullableText(values.apiListUrl) || "", "URL usada para listar tenants quando TENANT_SOURCE_MODE=api.");
            await saveSystemSetting(TENANT_API_FIND_URL_SETTING_CODE, "URL da API para buscar tenant", trimNullableText(values.apiFindUrl) || "", "URL opcional usada para buscar tenant por codigo. Use {customCode}.");
            await saveSystemSetting(TENANT_API_HEADERS_SETTING_CODE, "Cabecalhos da API de tenants", trimNullableText(values.apiHeaders) || "", "JSON objeto com cabecalhos HTTP opcionais para a API de tenants.");

            await refreshSystemSettingsResource();
            notify("Origem dos tenants atualizada.", "success");
        },
    });
}

function getSystemSetting(code) {
    return state.resources.systemSettings.find((item) => item.code === code) || null;
}

async function saveSystemSetting(code, name, value, description) {
    const setting = getSystemSetting(code);
    const payload = { code, name, value, description };

    if (setting) {
        await state.api.updateSystemSetting(setting.id, payload);
        return;
    }

    await state.api.createSystemSetting(payload);
}

function parseSettingBoolean(value, fallbackValue) {
    if (value == null || String(value).trim() === "") {
        return Boolean(fallbackValue);
    }

    return !["0", "false", "no", "off", "disabled", "nao", "não"].includes(String(value).trim().toLowerCase());
}

function navigateToSyncForm(pathname, item) {
    if (item === null) {
        return;
    }

    const id = item && item.id ? Number(item.id) : null;
    let targetUrl = buildPageUrl(pathname);
    if (id) {
        targetUrl = appendQueryParameter(targetUrl, "id", String(id));
        targetUrl = appendQueryParameter(targetUrl, "action", "edit");
    } else {
        targetUrl = appendQueryParameter(targetUrl, "action", "include");
    }

    window.location.href = targetUrl;
}

function navigateToSyncList(pathname) {
    window.location.href = buildPageUrl(pathname);
}

function navigateToGeneralCrudList(key) {
    const config = GENERAL_CRUD_PAGES[key];
    if (!config) {
        return;
    }

    let targetUrl = buildPageUrl(config.listPath);
    const optionListId = getPageOptionListId();
    if (key === "optionListItem" && optionListId) {
        targetUrl = appendQueryParameter(targetUrl, "optionListId", String(optionListId));
    }

    window.location.href = targetUrl;
}

function navigateToGeneralCrudForm(key, item) {
    const config = GENERAL_CRUD_PAGES[key];
    if (!config) {
        return;
    }

    let targetUrl = buildPageUrl(config.formPath);
    const optionListId = key === "optionListItem"
        ? (item && item.optionListId ? Number(item.optionListId) : getPageOptionListId())
        : null;
    if (optionListId) {
        targetUrl = appendQueryParameter(targetUrl, "optionListId", String(optionListId));
    }
    if (item && item.id) {
        targetUrl = appendQueryParameter(targetUrl, "id", String(item.id));
        targetUrl = appendQueryParameter(targetUrl, "action", "edit");
    } else {
        targetUrl = appendQueryParameter(targetUrl, "action", "include");
    }

    window.location.href = targetUrl;
}

function navigateToOutcomeForm(item) {
    let targetUrl = buildPageUrl("resultado-form.html");
    if (item && item.id) {
        targetUrl = appendQueryParameter(targetUrl, "id", String(item.id));
        targetUrl = appendQueryParameter(targetUrl, "action", "edit");
    } else {
        targetUrl = appendQueryParameter(targetUrl, "action", "include");
    }

    window.location.href = targetUrl;
}

function navigateToOutcomeList() {
    window.location.href = buildPageUrl("resultados.html");
}

function navigateToValidationRuleForm(item) {
    let targetUrl = buildPageUrl("validacao-form.html");
    if (item && item.id) {
        targetUrl = appendQueryParameter(targetUrl, "id", String(item.id));
        targetUrl = appendQueryParameter(targetUrl, "action", "edit");
    } else {
        targetUrl = appendQueryParameter(targetUrl, "action", "include");
    }

    window.location.href = targetUrl;
}

function navigateToValidationRuleList() {
    window.location.href = buildPageUrl("validacoes.html");
}

function navigateToRuleForm(item) {
    let targetUrl = buildPageUrl("regra-form.html");
    if (item && item.id) {
        targetUrl = appendQueryParameter(targetUrl, "id", String(item.id));
        targetUrl = appendQueryParameter(targetUrl, "action", "edit");
    } else {
        targetUrl = appendQueryParameter(targetUrl, "action", "include");
    }

    window.location.href = targetUrl;
}

function navigateToRuleList() {
    window.location.href = buildPageUrl("regras.html");
}

function appendQueryParameter(url, name, value) {
    return url + (url.includes("?") ? "&" : "?") + encodeURIComponent(name) + "=" + encodeURIComponent(value);
}

function getPageItemId() {
    const params = new URLSearchParams(window.location.search);
    const id = Number(params.get("id"));
    return Number.isFinite(id) && id > 0 ? id : null;
}

function getPageAction() {
    const action = new URLSearchParams(window.location.search).get("action");

    return action === "include" || action === "edit" ? action : "view";
}

function getPageOptionListId() {
    const id = Number(new URLSearchParams(window.location.search).get("optionListId"));
    return Number.isFinite(id) && id > 0 ? id : null;
}

function bindCrudFormButtons() {
    Object.entries(CRUD_FORM_PAGES).forEach(([key, config]) => {
        bindButton(config.includeButton, () => beginCrudFormAction(key, "include"));
        bindButton(config.editButton, () => beginCrudFormAction(key, "edit"));
        bindButton(config.deleteButton, () => deleteCrudFormRecord(key));
        bindButton(config.helpButton, () => showCrudFormHelp(key));
        bindButton(config.confirmButton, null, { themeColor: "primary", icon: "check" });
        bindButton(config.cancelButton, () => cancelCrudFormAction(key));
    });
}

function initializeCrudFormPages() {
    Object.entries(CRUD_FORM_PAGES).forEach(([key, config]) => {
        if (!$(config.formSelector).length) {
            return;
        }

        if (!state.crudForms[key]) {
            const hasId = Boolean(getPageItemId());
            const requestedAction = getPageAction();
            const mode = requestedAction === "include" || (requestedAction === "edit" && hasId) ? requestedAction : "view";
            state.crudForms[key] = { mode };
        }

        updateCrudFormState(key);
    });
}

function beginCrudFormAction(key, action) {
    const config = CRUD_FORM_PAGES[key];
    if (!config) {
        return;
    }

    if (action === "include") {
        window.location.href = appendQueryParameter(buildPageUrl(window.location.pathname.split("/").pop() || ""), "action", "include");
        return;
    }

    if (action === "edit" && !getPageItemId()) {
        throw new Error("Selecione um registro na pagina de pesquisa antes de alterar.");
    }

    state.crudForms[key] = { mode: action };
    updateCrudFormState(key);
}

function cancelCrudFormAction(key) {
    const config = CRUD_FORM_PAGES[key];
    if (!config) {
        return;
    }

    if (!getPageItemId()) {
        navigateToSyncList(config.listPath);
        return;
    }

    state.crudForms[key] = { mode: "view" };
    populateSynchronizationForms();
    updateCrudFormState(key);
}

async function deleteCrudFormRecord(key) {
    const config = CRUD_FORM_PAGES[key];
    const id = getPageItemId();
    if (!config || !id) {
        throw new Error("Abra um registro existente antes de excluir.");
    }

    if (!config.deleteApiMethod || typeof state.api[config.deleteApiMethod] !== "function") {
        throw new Error("Exclusao direta ainda nao esta habilitada para este cadastro.");
    }

    const label = config.deleteLabel || "registro";
    if (!window.confirm("Confirma a exclusao deste " + label + "?")) {
        return;
    }

    setButtonEnabled(config.deleteButton, false);
    try {
        await state.api[config.deleteApiMethod](id);
        notify("Registro excluido.", "success");
        navigateToSyncList(config.listPath);
    } catch (error) {
        setButtonEnabled(config.deleteButton, true);
        throw error;
    }
}

function showCrudFormHelp(key) {
    const config = CRUD_FORM_PAGES[key];
    if (!config) {
        return;
    }

    notify(config.helpText, "info");
}

function requireCrudFormEditing(key) {
    const mode = state.crudForms[key] ? state.crudForms[key].mode : "view";
    if (mode !== "include" && mode !== "edit") {
        throw new Error("Acione Incluir ou Alterar antes de confirmar.");
    }
}

function updateCrudFormState(key) {
    const config = CRUD_FORM_PAGES[key];
    const formState = state.crudForms[key] || { mode: "view" };
    const mode = formState.mode || "view";
    const isEditing = mode === "include" || mode === "edit";
    const hasId = Boolean(getPageItemId());
    const modeLabel = mode === "include" ? "Modo inclusao." : (mode === "edit" ? "Modo alteracao." : "Modo consulta.");

    setCrudFormFieldsEnabled(config.formSelector, isEditing);
    setButtonEnabled(config.includeButton, !isEditing);
    setButtonEnabled(config.editButton, !isEditing && hasId);
    setButtonEnabled(config.deleteButton, !isEditing && hasId);
    setButtonEnabled(config.helpButton, !isEditing);
    setButtonEnabled(config.confirmButton, isEditing);
    setButtonEnabled(config.cancelButton, isEditing);
    $(config.modeMessageSelector).text(modeLabel);
    $(config.formSelector).find(".crud-form-fields").toggleClass("is-readonly", !isEditing);
}

function getGeneralCrudKeyByFormPage() {
    return Object.keys(GENERAL_CRUD_PAGES).find((key) => GENERAL_CRUD_PAGES[key].formPage === state.page) || null;
}

function getGeneralCrudKeyByListPage() {
    return Object.keys(GENERAL_CRUD_PAGES).find((key) => GENERAL_CRUD_PAGES[key].listPage === state.page) || null;
}

function getGeneralCrudRecord(key) {
    const config = GENERAL_CRUD_PAGES[key];
    const id = getPageItemId();
    if (!config || !id) {
        return null;
    }

    return (state.resources[config.resourceKey] || []).find((item) => Number(item.id) === Number(id)) || null;
}

function getGeneralCrudListItems(key) {
    const config = GENERAL_CRUD_PAGES[key];
    const items = config ? (state.resources[config.resourceKey] || []) : [];
    return config && typeof config.filterItems === "function" ? config.filterItems(items) : items;
}

function initializeGeneralCrudFormPages() {
    const key = getGeneralCrudKeyByFormPage();
    if (!key) {
        return;
    }

    const config = GENERAL_CRUD_PAGES[key];
    const record = getGeneralCrudRecord(key);
    const action = getPageAction();
    const mode = action === "include" || (action === "edit" && record) ? action : "view";
    const title = mode === "include" ? "Novo " + config.singularLabel : config.pluralTitle;
    const heading = record ? record.name || record.label || record.code : "Novo " + config.singularLabel;

    $("#generalCrudFormTitle").text(title);
    $("#generalCrudFormHeading").text(heading);
    $("#generalCrudBackLink").attr("href", buildGeneralCrudBackUrl(key));

    state.crudForms[key] = { mode };
    state.generalCrudFormContext = { key, fields: config.fields(record), widgets: {} };
    buildGenericEditorFields(state.generalCrudFormContext.fields, config.initialValue(record), {
        context: state.generalCrudFormContext,
        hostSelector: "#generalCrudFormFields",
        inputPrefix: "general-crud-",
        refreshVisibility: () => refreshGenericEditorVisibility(state.generalCrudFormContext),
    });
    refreshGenericEditorVisibility(state.generalCrudFormContext);

    bindButton("#includeGeneralCrudFormButton", () => navigateToGeneralCrudForm(key));
    bindButton("#editGeneralCrudFormButton", () => {
        state.crudForms[key] = { mode: "edit" };
        updateGeneralCrudFormState(key);
    });
    bindButton("#deleteGeneralCrudFormButton", () => deleteGeneralCrudFormRecord(key));
    bindButton("#helpGeneralCrudFormButton", () => notify(config.helpText, "info"));
    bindButton("#cancelGeneralCrudFormButton", () => cancelGeneralCrudFormAction(key));

    $("#generalCrudForm").off("submit.generalCrud").on("submit.generalCrud", async (event) => {
        event.preventDefault();
        try {
            requireCrudFormEditing(key);
            const currentRecord = getGeneralCrudRecord(key);
            const values = collectGenericEditorValues(state.generalCrudFormContext);
            await config.save(currentRecord, values);
            notify(currentRecord ? "Registro atualizado." : "Registro criado.", "success");
            navigateToGeneralCrudList(key);
        } catch (error) {
            handleError(error);
        }
    });

    updateGeneralCrudFormState(key);
}

function initializeOutcomeFormPage() {
    if (state.page !== "outcome-form" || !$("#outcomeEditorForm").length) {
        return;
    }

    const outcome = getOutcomeFormRecord();
    const action = getPageAction();
    const mode = action === "include" || (action === "edit" && outcome) ? action : "view";
    state.crudForms.outcome = { mode };
    state.outcomeEditorContext.editingId = outcome ? Number(outcome.id) : null;

    $("#outcomeFormTitle").text(mode === "include" ? "Nova combinacao de resultados" : "Combinacao de resultados");
    $("#outcomeFormHeading").text(outcome ? outcome.name || outcome.code : "Novo resultado");
    prepareOutcomeForm(outcome);

    bindButton("#includeOutcomeFormButton", () => navigateToOutcomeForm());
    bindButton("#editOutcomeFormButton", () => {
        state.crudForms.outcome = { mode: "edit" };
        updateOutcomeFormState();
    });
    bindButton("#deleteOutcomeFormButton", async () => {
        const currentOutcome = getOutcomeFormRecord();
        if (!currentOutcome) {
            throw new Error("Abra uma combinacao existente antes de excluir.");
        }

        const deleted = await deleteOutcome(currentOutcome);
        if (deleted !== false) {
            navigateToOutcomeList();
        }
    });
    bindButton("#helpOutcomeFormButton", () => notify("Combinacoes agrupam valores dos campos de resultado para uso nas regras.", "info"));
    bindButton("#cancelOutcomeFormButton", () => {
        if (!getPageItemId()) {
            navigateToOutcomeList();
            return;
        }

        state.crudForms.outcome = { mode: "view" };
        initializeOutcomeFormPage();
    });
    bindButton("#confirmOutcomeFormButton", null, { themeColor: "primary", icon: "save" });

    updateOutcomeFormState();
}

function getOutcomeFormRecord() {
    const id = getPageItemId();
    if (!id) {
        return null;
    }

    return state.resources.outcomes.find((item) => Number(item.id) === Number(id)) || null;
}

function prepareOutcomeForm(outcome) {
    const parameter = requireCurrentParameter(1);
    if (!parameter) {
        return;
    }

    $("#outcomeCodeInput").data("kendoTextBox").value(outcome ? outcome.code : "");
    $("#outcomeNameInput").data("kendoTextBox").value(outcome ? outcome.name : "");
    $("#outcomeDescriptionInput").data("kendoTextArea").value(outcome ? outcome.description || "" : "");
    state.outcomeEditorContext.widgets = [];
    renderOutcomeResultValues(outcome);
}

function updateOutcomeFormState() {
    const formState = state.crudForms.outcome || { mode: "view" };
    const mode = formState.mode || "view";
    const isEditing = mode === "include" || mode === "edit";
    const hasId = Boolean(getPageItemId());
    const modeLabel = mode === "include" ? "Modo inclusao." : (mode === "edit" ? "Modo alteracao." : "Modo consulta.");

    setCrudFormFieldsEnabled("#outcomeEditorForm", isEditing);
    setButtonEnabled("#includeOutcomeFormButton", !isEditing);
    setButtonEnabled("#editOutcomeFormButton", !isEditing && hasId);
    setButtonEnabled("#deleteOutcomeFormButton", !isEditing && hasId);
    setButtonEnabled("#helpOutcomeFormButton", !isEditing);
    setButtonEnabled("#confirmOutcomeFormButton", isEditing);
    setButtonEnabled("#cancelOutcomeFormButton", isEditing);
    $("#outcomeFormModeMessage").text(modeLabel);
    $("#outcomeCrudFields").toggleClass("is-readonly", !isEditing);
}

function initializeValidationRuleFormPage() {
    if (state.page !== "validation-rule-form" || !$("#validationRuleEditorForm").length) {
        return;
    }

    const validationRule = getValidationRuleFormRecord();
    const action = getPageAction();
    const mode = action === "include" || (action === "edit" && validationRule) ? action : "view";
    state.crudForms.validationRule = { mode };
    state.validationRuleEditorContext.editingId = validationRule ? Number(validationRule.id) : null;

    $("#validationRuleFormTitle").text(mode === "include" ? "Nova validacao" : "Validacao cruzada");
    $("#validationRuleFormHeading").text(validationRule ? validationRule.name || validationRule.code : "Nova validacao");
    prepareValidationRuleForm(validationRule);

    bindButton("#includeValidationRuleFormButton", () => navigateToValidationRuleForm());
    bindButton("#editValidationRuleFormButton", () => {
        state.crudForms.validationRule = { mode: "edit" };
        updateValidationRuleFormState();
    });
    bindButton("#deleteValidationRuleFormButton", async () => {
        const currentValidationRule = getValidationRuleFormRecord();
        if (!currentValidationRule) {
            throw new Error("Abra uma validacao existente antes de excluir.");
        }

        const deleted = await deleteValidationRule(currentValidationRule);
        if (deleted !== false) {
            navigateToValidationRuleList();
        }
    });
    bindButton("#helpValidationRuleFormButton", () => notify("Validacoes cruzadas restringem valores conforme outras condicoes e resultados.", "info"));
    bindButton("#cancelValidationRuleFormButton", () => {
        if (!getPageItemId()) {
            navigateToValidationRuleList();
            return;
        }

        state.crudForms.validationRule = { mode: "view" };
        initializeValidationRuleFormPage();
    });
    bindButton("#confirmValidationRuleFormButton", null, { themeColor: "primary", icon: "save" });

    updateValidationRuleFormState();
}

function getValidationRuleFormRecord() {
    const id = getPageItemId();
    if (!id) {
        return null;
    }

    return state.resources.validationRules.find((item) => Number(item.id) === Number(id)) || null;
}

function prepareValidationRuleForm(validationRule) {
    const parameter = requireCurrentParameter(2);
    if (!parameter) {
        return;
    }

    $("#validationRuleCodeInput").data("kendoTextBox").value(validationRule ? validationRule.code : "");
    $("#validationRuleNameInput").data("kendoTextBox").value(validationRule ? validationRule.name : "");
    $("#validationRuleAllowedValuesInput").data("kendoTextBox").value(validationRule ? (validationRule.allowedValues || []).join(", ") : "");
    $("#validationRuleMessageInput").data("kendoTextBox").value(validationRule ? validationRule.message || "" : "");
    $("#validationRuleDescriptionInput").data("kendoTextArea").value(validationRule ? validationRule.description || "" : "");
    $("#validationRuleActiveInput").data("kendoSwitch").check(validationRule ? Boolean(validationRule.active) : true);
    $("#validationRuleTargetTypeInput").data("kendoDropDownList").value(validationRule ? validationRule.targetType || "condition" : "condition");
    refreshValidationRuleTargetFieldOptions();
    $("#validationRuleTargetFieldInput").data("kendoDropDownList").value(validationRule ? String(validationRule.targetFieldId || "") : "");
    renderValidationCriteriaRows(validationRule ? validationRule.criteria || [] : []);
}

function updateValidationRuleFormState() {
    const formState = state.crudForms.validationRule || { mode: "view" };
    const mode = formState.mode || "view";
    const isEditing = mode === "include" || mode === "edit";
    const hasId = Boolean(getPageItemId());
    const modeLabel = mode === "include" ? "Modo inclusao." : (mode === "edit" ? "Modo alteracao." : "Modo consulta.");

    setCrudFormFieldsEnabled("#validationRuleEditorForm", isEditing);
    setButtonEnabled("#addValidationCriterionButton", isEditing);
    $("#validationRuleCriteriaContainer .clause-row button").each((_, element) => setButtonEnabled(element, isEditing));
    setButtonEnabled("#includeValidationRuleFormButton", !isEditing);
    setButtonEnabled("#editValidationRuleFormButton", !isEditing && hasId);
    setButtonEnabled("#deleteValidationRuleFormButton", !isEditing && hasId);
    setButtonEnabled("#helpValidationRuleFormButton", !isEditing);
    setButtonEnabled("#confirmValidationRuleFormButton", isEditing);
    setButtonEnabled("#cancelValidationRuleFormButton", isEditing);
    $("#validationRuleFormModeMessage").text(modeLabel);
    $("#validationRuleCrudFields").toggleClass("is-readonly", !isEditing);
}

function initializeRuleFormPage() {
    if (state.page !== "rule-form" || !$("#ruleEditorForm").length) {
        return;
    }

    const rule = getRuleFormRecord();
    const action = getPageAction();
    const mode = action === "include" || (action === "edit" && rule) ? action : "view";
    state.crudForms.rule = { mode };
    state.ruleEditorContext.editingId = null;

    $("#ruleFormTitle").text(mode === "include" ? "Nova regra" : "Regra");
    $("#ruleFormHeading").text(rule ? (mode === "edit" ? "Nova versao de " : "") + (rule.name || "#" + rule.id) : "Nova regra");
    prepareRuleForm(rule);

    bindButton("#includeRuleFormButton", () => navigateToRuleForm());
    bindButton("#editRuleFormButton", () => {
        state.crudForms.rule = { mode: "edit" };
        prepareRuleForm(getRuleFormRecord());
        updateRuleFormState();
    });
    bindButton("#deleteRuleFormButton", async () => {
        const currentRule = getRuleFormRecord();
        if (!currentRule) {
            throw new Error("Abra uma regra existente antes de excluir.");
        }

        const deleted = await deleteRule(currentRule);
        if (deleted !== false) {
            navigateToRuleList();
        }
    });
    bindButton("#helpRuleFormButton", () => notify("Regras nao sao alteradas diretamente. Use Alterar para criar uma nova versao preservando o historico.", "info"));
    bindButton("#cancelRuleFormButton", () => {
        if (!getPageItemId()) {
            navigateToRuleList();
            return;
        }

        state.crudForms.rule = { mode: "view" };
        initializeRuleFormPage();
    });
    bindButton("#confirmRuleFormButton", null, { themeColor: "primary", icon: "save" });

    updateRuleFormState();
}

function getRuleFormRecord() {
    const id = getPageItemId();
    if (!id) {
        return null;
    }

    return state.resources.rules.find((item) => Number(item.id) === Number(id)) || null;
}

function prepareRuleForm(rule) {
    const parameter = requireCurrentParameter(3);
    if (!parameter) {
        return;
    }

    const sourceRule = rule || null;
    const mode = state.crudForms.rule ? state.crudForms.rule.mode : "view";
    const outcomes = getOutcomes();
    if (!outcomes.length) {
        notify("Cadastre ao menos uma combinacao para conseguir salvar a regra.", "warning");
    }

    $("#ruleNameInput").data("kendoTextBox").value(sourceRule ? sourceRule.name : "");
    $("#rulePriorityInput").data("kendoNumericTextBox").value(sourceRule ? normalizeManualPriority(sourceRule.priority) : null);
    const outcomeWidget = $("#ruleOutcomeInput").data("kendoDropDownList");
    outcomeWidget.setDataSource(new kendo.data.DataSource({ data: outcomes }));
    outcomeWidget.value(sourceRule ? String(sourceRule.outcomeId || "") : "");
    $("#ruleActiveInput").data("kendoSwitch").check(sourceRule ? Boolean(sourceRule.active) : true);
    $("#ruleValidFromInput").data("kendoDateTimePicker").value(sourceRule && mode === "view" && sourceRule.validFrom ? new Date(sourceRule.validFrom) : new Date());
    $("#ruleValidUntilInput").data("kendoDateTimePicker").value(sourceRule && mode === "view" && sourceRule.validUntil ? new Date(sourceRule.validUntil) : null);
    $("#ruleDescriptionInput").data("kendoTextArea").value(sourceRule ? sourceRule.description || "" : "");

    const clausesContainer = $("#ruleClausesContainer");
    clausesContainer.empty();
    if (!outcomes.length) {
        clausesContainer.append('<div class="empty-state" style="min-height:120px;">Este parametro ainda nao possui combinacoes de resultados. Voce pode preparar a regra agora, mas precisara cadastrar uma combinacao antes de salvar.</div>');
    }

    const conditions = getConditions();
    const clauses = sourceRule && Array.isArray(sourceRule.clauses) ? sourceRule.clauses : [];
    if (clauses.length) {
        clauses.forEach((clause) => addClauseRow(clause));
    } else if (conditions.length) {
        addClauseRow({});
    } else {
        clausesContainer.append('<div class="empty-state" style="min-height:120px;">Este parametro nao possui condicoes. Salve a regra sem clausulas para usar uma combinacao direta de resultados.</div>');
    }

    updateRulePriorityPreview();
}

function updateRuleFormState() {
    const formState = state.crudForms.rule || { mode: "view" };
    const mode = formState.mode || "view";
    const isEditing = mode === "include" || mode === "edit";
    const hasId = Boolean(getPageItemId());
    const modeLabel = mode === "include" ? "Modo inclusao." : (mode === "edit" ? "Modo nova versao." : "Modo consulta.");

    setCrudFormFieldsEnabled("#ruleEditorForm", isEditing);
    setButtonEnabled("#addClauseButton", isEditing);
    $("#ruleClausesContainer .clause-row button").each((_, element) => setButtonEnabled(element, isEditing));
    setButtonEnabled("#includeRuleFormButton", !isEditing);
    setButtonEnabled("#editRuleFormButton", !isEditing && hasId);
    setButtonEnabled("#deleteRuleFormButton", !isEditing && hasId);
    setButtonEnabled("#helpRuleFormButton", !isEditing);
    setButtonEnabled("#confirmRuleFormButton", isEditing);
    setButtonEnabled("#cancelRuleFormButton", isEditing);
    $("#ruleFormModeMessage").text(modeLabel);
    $("#ruleCrudFields").toggleClass("is-readonly", !isEditing);
}

function buildGeneralCrudBackUrl(key) {
    const config = GENERAL_CRUD_PAGES[key];
    let url = buildPageUrl(config.listPath);
    const optionListId = getPageOptionListId();
    if (key === "optionListItem" && optionListId) {
        url = appendQueryParameter(url, "optionListId", String(optionListId));
    }

    return url;
}

function cancelGeneralCrudFormAction(key) {
    if (!getPageItemId()) {
        navigateToGeneralCrudList(key);
        return;
    }

    state.crudForms[key] = { mode: "view" };
    initializeGeneralCrudFormPages();
}

async function deleteGeneralCrudFormRecord(key) {
    const config = GENERAL_CRUD_PAGES[key];
    const record = getGeneralCrudRecord(key);
    if (!config || !record) {
        throw new Error("Abra um registro existente antes de excluir.");
    }

    const deleted = await config.remove(record);
    if (deleted !== false) {
        navigateToGeneralCrudList(key);
    }
}

function updateGeneralCrudFormState(key) {
    const config = GENERAL_CRUD_PAGES[key];
    const formState = state.crudForms[key] || { mode: "view" };
    const mode = formState.mode || "view";
    const isEditing = mode === "include" || mode === "edit";
    const hasId = Boolean(getPageItemId());
    const modeLabel = mode === "include" ? "Modo inclusao." : (mode === "edit" ? "Modo alteracao." : "Modo consulta.");

    setCrudFormFieldsEnabled("#generalCrudForm", isEditing);
    setButtonEnabled("#includeGeneralCrudFormButton", !isEditing);
    setButtonEnabled("#editGeneralCrudFormButton", !isEditing && hasId);
    setButtonEnabled("#deleteGeneralCrudFormButton", !isEditing && hasId);
    setButtonEnabled("#helpGeneralCrudFormButton", !isEditing);
    setButtonEnabled("#confirmGeneralCrudFormButton", isEditing);
    setButtonEnabled("#cancelGeneralCrudFormButton", isEditing);
    $("#generalCrudFormModeMessage").text(modeLabel);
    $("#generalCrudFormFields").toggleClass("is-readonly", !isEditing);
}

function setCrudFormFieldsEnabled(formSelector, enabled) {
    $(formSelector).find(".crud-form-fields input, .crud-form-fields textarea").each((_, element) => {
        setWidgetEnabled($(element), enabled);
    });
}

function setWidgetEnabled(element, enabled) {
    const widget = element.data("kendoSwitch")
        || element.data("kendoDropDownList")
        || element.data("kendoMultiSelect")
        || element.data("kendoDateTimePicker")
        || element.data("kendoDatePicker")
        || element.data("kendoNumericTextBox")
        || element.data("kendoTextArea")
        || element.data("kendoTextBox");

    if (widget && typeof widget.enable === "function") {
        widget.enable(Boolean(enabled));
        return;
    }

    element.prop("disabled", !enabled);
}

function setButtonEnabled(selector, enabled) {
    const element = $(selector);
    if (!element.length) {
        return;
    }

    const widget = element.data("kendoButton");
    if (widget && typeof widget.enable === "function") {
        widget.enable(Boolean(enabled));
    }

    element.prop("disabled", !enabled);
}

function initSynchronizationFormWidgets() {
    $("#subscriberSystemTenantInput").kendoDropDownList({
        optionLabel: "Criar/usar pelo codigo informado",
        dataTextField: "label",
        dataValueField: "id",
        dataSource: [],
        change: syncSubscriberFieldsFromTenant,
    });
    $("#subscriberCodeInput").kendoTextBox();
    $("#subscriberNameInput").kendoTextBox();
    $("#subscriberActiveInput").kendoSwitch({ checked: true });
    $("#subscriberDescriptionInput").kendoTextArea({ rows: 4 });

    $("#subscriberConnectionSubscriberInput").kendoDropDownList({ optionLabel: "Selecione o assinante", dataTextField: "name", dataValueField: "id", dataSource: [] });
    $("#subscriberConnectionCodeInput").kendoTextBox();
    $("#subscriberConnectionNameInput").kendoTextBox();
    $("#subscriberConnectionTypeInput").kendoDropDownList({ dataTextField: "label", dataValueField: "value", dataSource: SUBSCRIBER_CONNECTION_TYPES, change: refreshSubscriberConnectionFieldVisibility });
    $("#subscriberConnectionHostInput").kendoTextBox();
    $("#subscriberConnectionPortInput").kendoNumericTextBox({ format: "n0", decimals: 0, min: 1, spinners: false });
    $("#subscriberConnectionDatabaseNameInput").kendoTextBox();
    $("#subscriberConnectionSchemaNameInput").kendoTextBox();
    $("#subscriberConnectionUsernameInput").kendoTextBox();
    $("#subscriberConnectionPasswordInput").kendoTextBox();
    $("#subscriberConnectionApiBaseUrlInput").kendoTextBox();
    $("#subscriberConnectionActiveInput").kendoSwitch({ checked: true });
    $("#subscriberConnectionValidFromInput").kendoDateTimePicker({ format: "dd/MM/yyyy HH:mm", value: new Date() });
    $("#subscriberConnectionValidUntilInput").kendoDateTimePicker({ format: "dd/MM/yyyy HH:mm" });

    $("#syncPolicyTargetTableInput").kendoDropDownList({ optionLabel: "Selecione a tabela", dataTextField: "label", dataValueField: "value", dataSource: SYNC_TARGET_TABLES });
    $("#syncPolicyModeInput").kendoDropDownList({ dataTextField: "label", dataValueField: "value", dataSource: SYNC_POLICY_MODES });
    $("#syncPolicySubscriberInput").kendoDropDownList({ optionLabel: "Todos os assinantes", dataTextField: "name", dataValueField: "id", dataSource: [] });
    $("#syncPolicyParameterGroupInput").kendoDropDownList({ optionLabel: "Todos os grupos", dataTextField: "name", dataValueField: "id", dataSource: [] });
    $("#syncPolicyParameterTypeInput").kendoTextBox();
    $("#syncPolicyParameterInput").kendoDropDownList({ optionLabel: "Todos os parametros", dataTextField: "name", dataValueField: "id", dataSource: [] });
    $("#syncPolicyRequiresAcceptanceInput").kendoSwitch({ checked: false });
    $("#syncPolicyMandatoryInput").kendoSwitch({ checked: false });
    $("#syncPolicyActiveInput").kendoSwitch({ checked: true });
    $("#syncPolicyValidFromInput").kendoDateTimePicker({ format: "dd/MM/yyyy HH:mm", value: new Date() });
    $("#syncPolicyValidUntilInput").kendoDateTimePicker({ format: "dd/MM/yyyy HH:mm" });
    $("#syncPolicyDescriptionInput").kendoTextArea({ rows: 4 });

    $("#syncPendingSubscriberInput").kendoDropDownList({ optionLabel: "Selecione o assinante", dataTextField: "name", dataValueField: "id", dataSource: [] });
    $("#syncPendingPolicyInput").kendoDropDownList({ optionLabel: "Sem politica vinculada", dataTextField: "label", dataValueField: "id", dataSource: [] });
    $("#syncPendingParameterInput").kendoDropDownList({ optionLabel: "Sem parametro vinculado", dataTextField: "name", dataValueField: "id", dataSource: [] });
    $("#syncPendingStatusInput").kendoDropDownList({ dataTextField: "label", dataValueField: "value", dataSource: SYNC_PENDING_STATUSES });
    $("#syncPendingOperationInput").kendoDropDownList({ dataTextField: "label", dataValueField: "value", dataSource: SYNC_PENDING_OPERATIONS });
    $("#syncPendingSourceObjectTypeInput").kendoTextBox();
    $("#syncPendingSourceObjectIdInput").kendoNumericTextBox({ format: "n0", decimals: 0, min: 1, spinners: false });
    $("#syncPendingPayloadInput").kendoTextArea({ rows: 10 });
    $("#syncPendingAcceptedAtInput").kendoDateTimePicker({ format: "dd/MM/yyyy HH:mm" });
    $("#syncPendingAppliedAtInput").kendoDateTimePicker({ format: "dd/MM/yyyy HH:mm" });
    $("#syncPendingErrorMessageInput").kendoTextArea({ rows: 4 });
}

function populateSynchronizationForms() {
    populateSynchronizationDropDowns();
    populateSubscriberForm();
    populateSubscriberConnectionForm();
    populateSynchronizationPolicyForm();
    populateSynchronizationPendingForm();
    initializeCrudFormPages();
}

function populateSynchronizationDropDowns() {
    setDropDownData("subscriberSystemTenantInput", getSystemTenants().map((item) => Object.assign({}, item, { label: item.customCode + " | " + item.name })));
    setDropDownData("subscriberConnectionSubscriberInput", getSubscribers());
    setDropDownData("syncPolicySubscriberInput", getSubscribers());
    setDropDownData("syncPolicyParameterGroupInput", getParameterGroups());
    setDropDownData("syncPolicyParameterInput", getAllParameters());
    setDropDownData("syncPendingSubscriberInput", getSubscribers());
    setDropDownData("syncPendingParameterInput", getAllParameters());
    setDropDownData("syncPendingPolicyInput", getSynchronizationPolicies().map((item) => Object.assign({}, item, { label: buildSynchronizationPolicyLabel(item) })));
}

function setDropDownData(elementId, items) {
    const widget = $("#" + elementId).data("kendoDropDownList");
    if (!widget) {
        return;
    }

    const currentValue = widget.value();
    widget.setDataSource(new kendo.data.DataSource({ data: items || [] }));
    widget.value(currentValue || "");
}

function populateSubscriberForm() {
    if (!$("#subscriberForm").length) {
        return;
    }

    const id = getPageItemId();
    const item = id ? state.resources.subscribers.find((entry) => Number(entry.id) === id) : null;
    $("#subscriberFormTitle").text(item ? "Editar assinante" : "Novo assinante");
    $("#subscriberFormHeading").text(item ? "Assinante " + item.name : "Novo assinante");
    setWidgetValue("subscriberSystemTenantInput", item ? item.systemTenantId : "");
    setWidgetValue("subscriberCodeInput", item ? item.code : "");
    setWidgetValue("subscriberNameInput", item ? item.name : "");
    setWidgetValue("subscriberActiveInput", item ? item.active : true);
    setWidgetValue("subscriberDescriptionInput", item ? item.description : "");
}

function syncSubscriberFieldsFromTenant() {
    const tenantId = getWidgetValue("subscriberSystemTenantInput");
    const tenant = state.resources.systemTenants.find((item) => Number(item.id) === Number(tenantId));
    if (!tenant) {
        return;
    }

    setWidgetValue("subscriberCodeInput", tenant.customCode);
    setWidgetValue("subscriberNameInput", tenant.name);
    setWidgetValue("subscriberActiveInput", tenant.siStatus !== "inactive");
    setWidgetValue("subscriberDescriptionInput", tenant.description || "");
}

function populateSubscriberConnectionForm() {
    if (!$("#subscriberConnectionForm").length) {
        return;
    }

    const id = getPageItemId();
    const item = id ? state.resources.subscriberConnections.find((entry) => Number(entry.id) === id) : null;
    $("#subscriberConnectionFormTitle").text(item ? "Editar conexao do assinante" : "Nova conexao do assinante");
    $("#subscriberConnectionFormHeading").text(item ? "Conexao " + item.name : "Nova conexao do assinante");
    setWidgetValue("subscriberConnectionSubscriberInput", item ? item.subscriberId : "");
    setWidgetValue("subscriberConnectionCodeInput", item ? item.code : "");
    setWidgetValue("subscriberConnectionNameInput", item ? item.name : "");
    setWidgetValue("subscriberConnectionTypeInput", item ? item.connectionType : "database");
    setWidgetValue("subscriberConnectionHostInput", item ? item.host : "");
    setWidgetValue("subscriberConnectionPortInput", item ? item.port : null);
    setWidgetValue("subscriberConnectionDatabaseNameInput", item ? item.databaseName : "");
    setWidgetValue("subscriberConnectionSchemaNameInput", item ? item.schemaName : "param");
    setWidgetValue("subscriberConnectionUsernameInput", item ? item.username : "");
    setWidgetValue("subscriberConnectionPasswordInput", "");
    setWidgetValue("subscriberConnectionApiBaseUrlInput", item ? item.apiBaseUrl : "");
    setWidgetValue("subscriberConnectionActiveInput", item ? item.active : true);
    setWidgetValue("subscriberConnectionValidFromInput", item && item.validFrom ? new Date(item.validFrom) : new Date());
    setWidgetValue("subscriberConnectionValidUntilInput", item && item.validUntil ? new Date(item.validUntil) : null);
    refreshSubscriberConnectionFieldVisibility();
}

function populateSynchronizationPolicyForm() {
    if (!$("#synchronizationPolicyForm").length) {
        return;
    }

    const id = getPageItemId();
    const item = id ? state.resources.synchronizationPolicies.find((entry) => Number(entry.id) === id) : null;
    $("#synchronizationPolicyFormTitle").text(item ? "Editar politica de sincronizacao" : "Nova politica de sincronizacao");
    $("#synchronizationPolicyFormHeading").text(item ? "Politica de sincronizacao" : "Nova politica de sincronizacao");
    setWidgetValue("syncPolicyTargetTableInput", item ? item.targetTable : "");
    setWidgetValue("syncPolicyModeInput", item ? item.mode : "independent");
    setWidgetValue("syncPolicySubscriberInput", item ? item.subscriberId : "");
    setWidgetValue("syncPolicyParameterGroupInput", item ? item.parameterGroupId : "");
    setWidgetValue("syncPolicyParameterTypeInput", item ? item.parameterType : "");
    setWidgetValue("syncPolicyParameterInput", item ? item.parameterId : "");
    setWidgetValue("syncPolicyRequiresAcceptanceInput", item ? item.requiresAcceptance : false);
    setWidgetValue("syncPolicyMandatoryInput", item ? item.mandatory : false);
    setWidgetValue("syncPolicyActiveInput", item ? item.active : true);
    setWidgetValue("syncPolicyValidFromInput", item && item.validFrom ? new Date(item.validFrom) : new Date());
    setWidgetValue("syncPolicyValidUntilInput", item && item.validUntil ? new Date(item.validUntil) : null);
    setWidgetValue("syncPolicyDescriptionInput", item ? item.description : "");
}

function populateSynchronizationPendingForm() {
    if (!$("#synchronizationPendingForm").length) {
        return;
    }

    const id = getPageItemId();
    const item = id ? state.resources.synchronizationPendings.find((entry) => Number(entry.id) === id) : null;
    $("#synchronizationPendingFormTitle").text(item ? "Editar pendencia de sincronizacao" : "Nova pendencia de sincronizacao");
    $("#synchronizationPendingFormHeading").text(item ? "Pendencia de sincronizacao" : "Nova pendencia de sincronizacao");
    setWidgetValue("syncPendingSubscriberInput", item ? item.subscriberId : "");
    setWidgetValue("syncPendingPolicyInput", item ? item.policyId : "");
    setWidgetValue("syncPendingParameterInput", item ? item.parameterId : "");
    setWidgetValue("syncPendingStatusInput", item ? item.status : "pending");
    setWidgetValue("syncPendingOperationInput", item ? item.operation : "update");
    setWidgetValue("syncPendingSourceObjectTypeInput", item ? item.sourceObjectType : "");
    setWidgetValue("syncPendingSourceObjectIdInput", item ? item.sourceObjectId : null);
    setWidgetValue("syncPendingPayloadInput", item ? item.payloadText : "{}");
    setWidgetValue("syncPendingAcceptedAtInput", item && item.acceptedAt ? new Date(item.acceptedAt) : null);
    setWidgetValue("syncPendingAppliedAtInput", item && item.appliedAt ? new Date(item.appliedAt) : null);
    setWidgetValue("syncPendingErrorMessageInput", item ? item.errorMessage : "");
    $(".sync-pending-action").toggle(Boolean(item));
}

function setWidgetValue(elementId, value) {
    const element = $("#" + elementId);
    const widget = element.data("kendoSwitch")
        || element.data("kendoDropDownList")
        || element.data("kendoDateTimePicker")
        || element.data("kendoNumericTextBox")
        || element.data("kendoTextArea")
        || element.data("kendoTextBox");

    if (!widget) {
        element.val(value == null ? "" : value);
        return;
    }

    if (typeof widget.check === "function") {
        widget.check(Boolean(value));
        return;
    }

    widget.value(value == null ? "" : value);
}

function getWidgetValue(elementId) {
    const element = $("#" + elementId);
    const widget = element.data("kendoSwitch")
        || element.data("kendoDropDownList")
        || element.data("kendoDateTimePicker")
        || element.data("kendoNumericTextBox")
        || element.data("kendoTextArea")
        || element.data("kendoTextBox");

    if (!widget) {
        return element.val();
    }

    if (typeof widget.check === "function") {
        return widget.check();
    }

    return widget.value();
}

function refreshSubscriberConnectionFieldVisibility() {
    const type = getWidgetValue("subscriberConnectionTypeInput") || "database";
    $(".subscriber-connection-db-field").toggle(type === "database");
    $(".subscriber-connection-api-field").toggle(type === "api");
}

function toOptionalIri(resourceName, id) {
    return id == null || id === "" ? null : buildResourceIri(runtimeConfig.apiBaseUrl, resourceName, id);
}

function toIsoDateTimeOrNull(value) {
    if (!value) {
        return null;
    }

    const date = value instanceof Date ? value : new Date(value);
    return Number.isNaN(date.getTime()) ? null : date.toISOString();
}

async function saveSubscriberForm() {
    const id = getPageItemId();
    const payload = {
        code: trimText(getWidgetValue("subscriberCodeInput")),
        name: trimText(getWidgetValue("subscriberNameInput")),
        active: Boolean(getWidgetValue("subscriberActiveInput")),
        description: trimNullableText(getWidgetValue("subscriberDescriptionInput")),
        systemTenant: toOptionalIri("system_tenants", getWidgetValue("subscriberSystemTenantInput")),
    };

    if (!payload.code || !payload.name) {
        throw new Error("Informe codigo e nome do assinante.");
    }

    if (id) {
        await state.api.updateSubscriber(id, payload);
    } else {
        await state.api.createSubscriber(payload);
    }

    navigateToSyncList("assinantes.html");
}

async function saveSubscriberConnectionForm() {
    const id = getPageItemId();
    const subscriberId = getWidgetValue("subscriberConnectionSubscriberInput");
    const connectionType = getWidgetValue("subscriberConnectionTypeInput") || "database";
    const payload = {
        subscriber: toOptionalIri("subscribers", subscriberId),
        code: trimText(getWidgetValue("subscriberConnectionCodeInput")),
        name: trimText(getWidgetValue("subscriberConnectionNameInput")),
        connectionType,
        host: trimNullableText(getWidgetValue("subscriberConnectionHostInput")),
        port: readInteger(getWidgetValue("subscriberConnectionPortInput"), null),
        databaseName: trimNullableText(getWidgetValue("subscriberConnectionDatabaseNameInput")),
        schemaName: trimNullableText(getWidgetValue("subscriberConnectionSchemaNameInput")) || "param",
        username: trimNullableText(getWidgetValue("subscriberConnectionUsernameInput")),
        passwordSecret: trimNullableText(getWidgetValue("subscriberConnectionPasswordInput")),
        apiBaseUrl: trimNullableText(getWidgetValue("subscriberConnectionApiBaseUrlInput")),
        active: Boolean(getWidgetValue("subscriberConnectionActiveInput")),
        validFrom: toIsoDateTimeOrNull(getWidgetValue("subscriberConnectionValidFromInput")),
        validUntil: toIsoDateTimeOrNull(getWidgetValue("subscriberConnectionValidUntilInput")),
    };

    if (!payload.subscriber || !payload.code || !payload.name) {
        throw new Error("Informe assinante, codigo e nome da conexao.");
    }

    if (connectionType === "api") {
        payload.host = null;
        payload.port = null;
        payload.databaseName = null;
        payload.username = null;
    } else {
        payload.apiBaseUrl = null;
    }

    if (id) {
        await state.api.updateSubscriberConnection(id, payload);
    } else {
        await state.api.createSubscriberConnection(payload);
    }

    navigateToSyncList("conexoes-assinantes.html");
}

async function saveSynchronizationPolicyForm() {
    const id = getPageItemId();
    const payload = {
        targetTable: getWidgetValue("syncPolicyTargetTableInput"),
        mode: getWidgetValue("syncPolicyModeInput") || "independent",
        subscriber: toOptionalIri("subscribers", getWidgetValue("syncPolicySubscriberInput")),
        parameterGroup: toOptionalIri("parameter_groups", getWidgetValue("syncPolicyParameterGroupInput")),
        parameterType: trimNullableText(getWidgetValue("syncPolicyParameterTypeInput")),
        parameter: toOptionalIri("parameters", getWidgetValue("syncPolicyParameterInput")),
        requiresAcceptance: Boolean(getWidgetValue("syncPolicyRequiresAcceptanceInput")),
        mandatory: Boolean(getWidgetValue("syncPolicyMandatoryInput")),
        active: Boolean(getWidgetValue("syncPolicyActiveInput")),
        validFrom: toIsoDateTimeOrNull(getWidgetValue("syncPolicyValidFromInput")),
        validUntil: toIsoDateTimeOrNull(getWidgetValue("syncPolicyValidUntilInput")),
        description: trimNullableText(getWidgetValue("syncPolicyDescriptionInput")),
    };

    if (!payload.targetTable || !payload.validFrom) {
        throw new Error("Informe a tabela alvo e a vigencia inicial da politica.");
    }

    if (id) {
        await state.api.updateSynchronizationPolicy(id, payload);
    } else {
        await state.api.createSynchronizationPolicy(payload);
    }

    navigateToSyncList("politicas-sincronizacao.html");
}

async function saveSynchronizationPendingForm() {
    const id = getPageItemId();
    const payloadText = String(getWidgetValue("syncPendingPayloadInput") || "{}");
    let payloadObject = {};
    try {
        payloadObject = JSON.parse(payloadText || "{}");
    } catch (error) {
        throw new Error("O payload deve ser um JSON valido.");
    }

    const payload = {
        subscriber: toOptionalIri("subscribers", getWidgetValue("syncPendingSubscriberInput")),
        policy: toOptionalIri("synchronization_policies", getWidgetValue("syncPendingPolicyInput")),
        parameter: toOptionalIri("parameters", getWidgetValue("syncPendingParameterInput")),
        status: getWidgetValue("syncPendingStatusInput") || "pending",
        operation: getWidgetValue("syncPendingOperationInput") || "update",
        sourceObjectType: trimText(getWidgetValue("syncPendingSourceObjectTypeInput")),
        sourceObjectId: readInteger(getWidgetValue("syncPendingSourceObjectIdInput"), null),
        payload: payloadObject,
        acceptedAt: toIsoDateTimeOrNull(getWidgetValue("syncPendingAcceptedAtInput")),
        appliedAt: toIsoDateTimeOrNull(getWidgetValue("syncPendingAppliedAtInput")),
        errorMessage: trimNullableText(getWidgetValue("syncPendingErrorMessageInput")),
    };

    if (!payload.subscriber || !payload.sourceObjectType) {
        throw new Error("Informe o assinante e o tipo de objeto de origem.");
    }

    if (id) {
        await state.api.updateSynchronizationPending(id, payload);
    } else {
        await state.api.createSynchronizationPending(payload);
    }

    navigateToSyncList("pendencias-sincronizacao.html");
}

async function applySynchronizationPendingAction(action) {
    const id = getPageItemId();
    if (!id) {
        throw new Error("Salve a pendencia antes de executar a acao.");
    }

    const subscriberId = getWidgetValue("syncPendingSubscriberInput");
    const subscriber = state.resources.subscribers.find((item) => Number(item.id) === Number(subscriberId));
    if (!subscriber) {
        throw new Error("Selecione o assinante da pendencia.");
    }

    const message = trimNullableText(getWidgetValue("syncPendingErrorMessageInput"));
    if (action === "accept") {
        await state.api.acceptSynchronizationPending(id, subscriber.code);
    } else if (action === "reject") {
        await state.api.rejectSynchronizationPending(id, subscriber.code, message || "Pendencia rejeitada pela administracao.");
    } else if (action === "applied") {
        await state.api.markSynchronizationPendingApplied(id, subscriber.code);
    } else if (action === "error") {
        await state.api.markSynchronizationPendingError(id, subscriber.code, message || "Erro informado pela administracao.");
    }

    await refreshAllData();
    renderApplication();
    notify("Pendencia atualizada.", "success");
}

function openParameterGroupEditor(parameterGroup) {
    if (parameterGroup === null) {
        return;
    }

    openGenericEditor({
        title: parameterGroup ? "Editar grupo de parametros" : "Novo grupo de parametros",
        initialValue: parameterGroup || { code: "", name: "", description: "" },
        fields: [
            { name: "code", label: "Codigo", type: "text", required: true },
            { name: "name", label: "Nome", type: "text", required: true },
            { name: "description", label: "Descricao", type: "textarea", width: "full", rows: 4 },
        ],
        onSubmit: async (values) => {
            const payload = {
                code: normalizeCode(values.code || values.name),
                name: trimText(values.name),
                description: trimNullableText(values.description),
            };

            if (parameterGroup) {
                await state.api.updateParameterGroup(parameterGroup.id, payload);
                await refreshAndRender("Grupo de parametros atualizado.");
            } else {
                await state.api.createParameterGroup(payload);
                await refreshAndRender("Grupo de parametros criado.");
            }
        },
    });
}

function parameterGroupFields() {
    return [
        { name: "code", label: "Codigo", type: "text", required: true },
        { name: "name", label: "Nome", type: "text", required: true },
        { name: "description", label: "Descricao", type: "textarea", width: "full", rows: 4 },
    ];
}

async function saveParameterGroupFromValues(parameterGroup, values) {
    const payload = {
        code: normalizeCode(values.code || values.name),
        name: trimText(values.name),
        description: trimNullableText(values.description),
    };

    if (parameterGroup) {
        await state.api.updateParameterGroup(parameterGroup.id, payload);
    } else {
        await state.api.createParameterGroup(payload);
    }
}

async function deleteParameterGroup(parameterGroup) {
    if (!parameterGroup) {
        return false;
    }

    if (!window.confirm('Excluir o grupo de parametros "' + parameterGroup.name + '"?')) {
        return false;
    }

    await state.api.deleteParameterGroup(parameterGroup.id);
    await refreshAndRender("Grupo de parametros removido.");
    return true;
}

async function openParameterCopyWizard() {
    await ensureParameterCopyResourcesLoaded();
    await refreshParameterGroupsResource();

    const sourceParameter = (state.page === "parameter" ? getSelectedGridItem("parametersGrid") : null)
        || getCurrentParameter()
        || state.resources.parameters[0]
        || null;
    if (!sourceParameter) {
        notify("Cadastre ao menos um parametro antes de usar o assistente de copia.", "warning");
        return;
    }

    state.parameterCopyContext = createParameterCopyContext(sourceParameter.id);
    renderParameterCopyWizard();
    state.windows.parameterCopy.center().open();
}

async function ensureParameterCopyResourcesLoaded() {
    const needsReload = !state.resources.conditions.length
        || !state.resources.resultFields.length
        || !state.resources.outcomes.length
        || !state.resources.rules.length
        || !state.resources.optionLists.length
        || !state.resources.dataSources.length;

    if (!needsReload) {
        return;
    }

    const [
        conditions,
        resultFields,
        outcomes,
        rules,
        optionLists,
        dataSources,
    ] = await Promise.all([
        state.api.listConditions(),
        state.api.listResultFields(),
        state.api.listOutcomes(),
        state.api.listRules(),
        state.api.listOptionLists(),
        state.api.listDataSources(),
    ]);

    state.resources.conditions = conditions;
    state.resources.resultFields = resultFields;
    state.resources.outcomes = outcomes;
    state.resources.rules = rules;
    state.resources.optionLists = optionLists;
    state.resources.dataSources = dataSources;
}

function closeParameterCopyWizard() {
    state.parameterCopyContext = null;
    if (state.windows.parameterCopy) {
        state.windows.parameterCopy.close();
    }
}

function createParameterCopyContext(sourceParameterId) {
    const context = {
        step: 1,
        sourceParameterId: null,
        parameterDraft: null,
        conditionDrafts: [],
        resultFieldDrafts: [],
        selectedRuleIds: [],
        reviewValues: {},
        reviewRuleValues: {},
        reviewFieldRefs: [],
        reviewRuleClauseRefs: [],
    };

    resetParameterCopySource(context, sourceParameterId);
    return context;
}

function resetParameterCopySource(context, sourceParameterId) {
    const sourceParameter = state.resources.parameters.find((item) => Number(item.id) === Number(sourceParameterId));
    if (!sourceParameter) {
        throw new Error("Selecione um parametro de origem valido para iniciar a copia.");
    }

    context.sourceParameterId = Number(sourceParameter.id);
    context.parameterDraft = {
        code: normalizeCode((sourceParameter.code || sourceParameter.name || "PARAMETRO") + "_COPIA"),
        name: trimText(sourceParameter.name) ? trimText(sourceParameter.name) + " - copia" : "Parametro copiado",
        parameterGroupId: sourceParameter.parameterGroupId != null ? Number(sourceParameter.parameterGroupId) : null,
        deactivationDate: sourceParameter.deactivationDate || null,
        description: sourceParameter.description || "",
    };
    context.conditionDrafts = getConditionsByParameter(sourceParameter.id).map((item) => createParameterCopyFieldDraft(item, "condition"));
    context.resultFieldDrafts = getResultFieldsByParameter(sourceParameter.id).map((item) => createParameterCopyFieldDraft(item, "resultField"));
    context.reviewValues = {};
    context.reviewRuleValues = {};
    context.reviewFieldRefs = [];
    context.reviewRuleClauseRefs = [];
    context.selectedRuleIds = buildParameterCopyRulePreviews(context)
        .filter((preview) => preview.isSelectable)
        .map((preview) => Number(preview.rule.id));
}

function createParameterCopyFieldDraft(field, kind) {
    return {
        draftId: field && field.id != null ? kind + "-source-" + field.id : nextParameterCopyDraftId(kind),
        sourceId: field && field.id != null ? Number(field.id) : null,
        code: field && field.code ? field.code : "",
        name: field && field.name ? field.name : "",
        fieldType: field && field.fieldType ? field.fieldType : "text",
        sourceType: field && field.sourceType ? field.sourceType : "manual",
        optionListId: field && field.optionListId != null ? Number(field.optionListId) : null,
        dataSourceId: field && field.dataSourceId != null ? Number(field.dataSourceId) : null,
        referencedParameterId: field && field.referencedParameterId != null ? Number(field.referencedParameterId) : null,
        required: Boolean(field && field.required),
        multipleValues: Boolean(field && field.multipleValues),
        weight: kind === "condition" ? readInteger(field && field.weight, 0) : 0,
        options: Array.isArray(field && field.options) ? [...field.options] : [],
        optionsText: field && field.optionsText ? field.optionsText : (Array.isArray(field && field.options) ? field.options.join("\n") : ""),
        description: field && field.description ? field.description : "",
    };
}

function nextParameterCopyDraftId(kind) {
    return kind + "-draft-" + Date.now().toString(36) + "-" + Math.random().toString(36).slice(2, 8);
}

function renderParameterCopyWizard() {
    const context = state.parameterCopyContext;
    if (!context) {
        return;
    }

    const stepMetadata = {
        1: {
            title: "1. Parametro de origem",
            subtitle: "Escolha o parametro que sera copiado e defina os dados basicos do novo parametro.",
        },
        2: {
            title: "2. Modificacoes da copia",
            subtitle: "Ajuste as condicoes e os campos de resultado que devem existir no parametro novo.",
        },
        3: {
            title: "3. Regras para copiar",
            subtitle: "Selecione quais regras do parametro de origem devem ser reproduzidas na copia.",
        },
        4: {
            title: "4. Revisao final",
            subtitle: "Revise os valores faltantes para os novos campos e confirme a copia do parametro.",
        },
    };
    const currentStep = stepMetadata[context.step];

    $("#parameterCopyStepBadge").text("Passo " + context.step + " de 4");
    $("#parameterCopyTitle").text(currentStep.title);
    $("#parameterCopySubtitle").text(currentStep.subtitle);
    $("#backParameterCopyButton").toggle(context.step > 1);
    $("#nextParameterCopyButton").toggle(context.step < 4);
    $("#finishParameterCopyButton").toggle(context.step === 4);

    const body = $("#parameterCopyBody");
    body.empty();

    if (context.step === 1) {
        renderParameterCopyStepOne(body, context);
        return;
    }

    if (context.step === 2) {
        renderParameterCopyStepTwo(body, context);
        return;
    }

    if (context.step === 3) {
        renderParameterCopyStepThree(body, context);
        return;
    }

    renderParameterCopyStepFour(body, context);
}

function renderParameterCopyStepOne(host, context) {
    host.append(`
        <div class="copy-wizard-grid">
            <section class="copy-step-card">
                <h4>Origem da copia</h4>
                <p>Ao trocar a origem, o assistente recria os rascunhos de condicoes, campos, combinacoes e regras.</p>
                <div class="copy-draft-stack">
                    <label class="field-block">
                        <span>Parametro de origem</span>
                        <input id="parameterCopySourceSelector">
                    </label>
                </div>
            </section>
            <section class="copy-step-card">
                <h4>Novo parametro</h4>
                <p>Informe os dados basicos da copia antes de revisar condicoes, campos e regras.</p>
                <div class="copy-wizard-grid">
                    <label class="field-block">
                        <span>Codigo</span>
                        <input id="parameterCopyCodeInput">
                    </label>
                    <label class="field-block">
                        <span>Nome</span>
                        <input id="parameterCopyNameInput">
                    </label>
                    <label class="field-block">
                        <span>Grupo</span>
                        <input id="parameterCopyGroupInput">
                    </label>
                    <label class="field-block">
                        <span>Data de desativacao</span>
                        <input id="parameterCopyDeactivationDateInput">
                    </label>
                    <label class="field-block" style="grid-column: 1 / -1;">
                        <span>Descricao</span>
                        <textarea id="parameterCopyDescriptionInput"></textarea>
                    </label>
                </div>
            </section>
        </div>
    `);

    $("#parameterCopySourceSelector").kendoDropDownList({
        optionLabel: "Selecione um parametro",
        dataTextField: "name",
        dataValueField: "id",
        filter: "contains",
        dataSource: [...state.resources.parameters].sort(compareParametersForSelector),
        change: () => {
            const widget = $("#parameterCopySourceSelector").data("kendoDropDownList");
            const selectedId = widget ? widget.value() : null;
            if (!selectedId || Number(selectedId) === Number(context.sourceParameterId)) {
                return;
            }

            resetParameterCopySource(context, Number(selectedId));
            renderParameterCopyWizard();
        },
    });
    $("#parameterCopySourceSelector").data("kendoDropDownList").value(String(context.sourceParameterId));
    $("#parameterCopyCodeInput").kendoTextBox({ value: context.parameterDraft.code || "" });
    $("#parameterCopyNameInput").kendoTextBox({ value: context.parameterDraft.name || "" });
    $("#parameterCopyGroupInput").kendoDropDownList({
        optionLabel: "Sem grupo",
        dataTextField: "label",
        dataValueField: "value",
        dataSource: getParameterGroups().map((item) => ({ value: item.id, label: item.name })),
    });
    $("#parameterCopyGroupInput").data("kendoDropDownList").value(context.parameterDraft.parameterGroupId != null ? String(context.parameterDraft.parameterGroupId) : "");
    $("#parameterCopyDeactivationDateInput").kendoDatePicker({
        format: "dd/MM/yyyy",
        value: context.parameterDraft.deactivationDate ? kendo.parseDate(context.parameterDraft.deactivationDate) : null,
    });
    $("#parameterCopyDescriptionInput").kendoTextArea({
        rows: 4,
        value: context.parameterDraft.description || "",
        placeholder: "Descreva o objetivo do parametro copiado.",
    });
}

function renderParameterCopyStepTwo(host, context) {
    host.append(`
        <div class="copy-wizard-grid">
            <section class="copy-step-card">
                <div class="copy-draft-item-head">
                    <div>
                        <h4>Condicoes da copia</h4>
                        <p>Voce pode manter, editar, excluir ou adicionar condicoes antes de copiar as regras.</p>
                    </div>
                    <button type="button" data-copy-action="add-field" data-kind="condition">Adicionar condicao</button>
                </div>
                <div class="copy-draft-stack">
                    ${buildParameterCopyFieldDraftList(context.conditionDrafts, "condition")}
                </div>
            </section>
            <section class="copy-step-card">
                <div class="copy-draft-item-head">
                    <div>
                        <h4>Campos de resultado da copia</h4>
                        <p>Altere os campos antes de escolher as regras. Os novos campos serao revisados no passo final.</p>
                    </div>
                    <button type="button" data-copy-action="add-field" data-kind="resultField">Adicionar campo</button>
                </div>
                <div class="copy-draft-stack">
                    ${buildParameterCopyFieldDraftList(context.resultFieldDrafts, "resultField")}
                </div>
            </section>
        </div>
    `);

    bindParameterCopyActionButtons(host);
}

function renderParameterCopyStepThree(host, context) {
    const previews = buildParameterCopyRulePreviews(context);
    normalizeParameterCopySelectedRules(context, previews);

    host.append(`
        <section class="copy-step-card">
            <div class="copy-draft-item-head">
                <div>
                    <h4>Selecao de regras</h4>
                    <p>As regras copiadas usam apenas as condicoes que continuaram existindo na copia.</p>
                </div>
                <div class="copy-inline-actions">
                    <button type="button" data-copy-action="select-all-rules">Selecionar todas</button>
                    <button type="button" data-copy-action="clear-rules">Limpar</button>
                </div>
            </div>
            <div class="copy-rule-list">
                ${buildParameterCopyRuleList(previews, context)}
            </div>
        </section>
    `);

    bindParameterCopyActionButtons(host);
}

function buildParameterCopyFieldDraftList(drafts, kind) {
    if (!drafts.length) {
        return '<div class="mini-empty-state">Nenhum item mantido para a copia.</div>';
    }

    return drafts.map((draft) => `
        <article class="copy-draft-item">
            <div class="copy-draft-item-head">
                <div>
                    <strong>${htmlEncode(draft.name || "Sem nome")}</strong>
                    <span>${htmlEncode(buildParameterCopyFieldDraftSummary(draft, kind))}</span>
                </div>
                <span class="mode-badge neutral">${draft.sourceId != null ? "Copiado" : "Novo"}</span>
            </div>
            <div class="copy-inline-actions">
                <button type="button" data-copy-action="edit-field" data-kind="${kind}" data-draft-id="${htmlEncode(draft.draftId)}">Editar</button>
                <button type="button" data-copy-action="delete-field" data-kind="${kind}" data-draft-id="${htmlEncode(draft.draftId)}">Excluir</button>
            </div>
        </article>
    `).join("");
}

function buildParameterCopyFieldDraftSummary(draft, kind) {
    const parts = [
        draft.code || "Sem codigo",
        getFieldTypeLabel(draft.fieldType),
        buildSourceLabel(draft),
    ];

    if (kind === "condition") {
        parts.push(draft.required ? "Obrigatoria" : "Opcional");
        parts.push("Peso " + readInteger(draft.weight, 0));
    } else {
        parts.push(draft.required ? "Obrigatorio" : "Opcional");
    }

    if (draft.fieldType === "option" && draft.multipleValues) {
        parts.push("Multiplos valores");
    }

    return parts.join(" | ");
}

function bindParameterCopyActionButtons(host) {
    host.find("button").each((_, element) => {
        if (!$(element).data("kendoButton")) {
            $(element).kendoButton();
        }
    });

    host.find("[data-copy-action='add-field']").on("click", function handleAddDraft() {
        openParameterCopyFieldDraftEditor($(this).attr("data-kind"), null);
    });
    host.find("[data-copy-action='edit-field']").on("click", function handleEditDraft() {
        openParameterCopyFieldDraftEditor($(this).attr("data-kind"), $(this).attr("data-draft-id"));
    });
    host.find("[data-copy-action='delete-field']").on("click", function handleDeleteDraft() {
        deleteParameterCopyFieldDraft($(this).attr("data-kind"), $(this).attr("data-draft-id"));
    });
    host.find("[data-copy-action='select-all-rules']").on("click", function handleSelectAllRules() {
        const context = state.parameterCopyContext;
        if (!context) {
            return;
        }

        context.selectedRuleIds = buildParameterCopyRulePreviews(context)
            .filter((preview) => preview.isSelectable)
            .map((preview) => Number(preview.rule.id));
        renderParameterCopyWizard();
    });
    host.find("[data-copy-action='clear-rules']").on("click", function handleClearRules() {
        const context = state.parameterCopyContext;
        if (!context) {
            return;
        }

        context.selectedRuleIds = [];
        renderParameterCopyWizard();
    });
    host.find("[data-copy-rule-checkbox]").on("change", function handleRuleCheckboxChange() {
        const context = state.parameterCopyContext;
        if (!context) {
            return;
        }

        const ruleId = Number($(this).attr("data-copy-rule-checkbox"));
        const selected = new Set(context.selectedRuleIds.map(Number));
        if ($(this).is(":checked")) {
            selected.add(ruleId);
        } else {
            selected.delete(ruleId);
        }

        context.selectedRuleIds = [...selected];
    });
}

function openParameterCopyFieldDraftEditor(kind, draftId) {
    const context = state.parameterCopyContext;
    if (!context) {
        return;
    }

    const collection = kind === "condition" ? context.conditionDrafts : context.resultFieldDrafts;
    const existingDraft = collection.find((item) => item.draftId === draftId) || null;
    const descriptors = kind === "condition"
        ? buildFieldDefinitionDescriptors("condicao", { fieldTypes: FIELD_TYPES, includeWeight: true, includeMultipleValues: true, requiredLabel: "Preenchimento obrigatorio", forceOptionSourceList: true })
        : buildFieldDefinitionDescriptors("campo de resultado", { fieldTypes: RESULT_FIELD_TYPES, includeMultipleValues: true });

    openGenericEditor({
        title: existingDraft ? "Editar item da copia" : (kind === "condition" ? "Nova condicao da copia" : "Novo campo de resultado da copia"),
        initialValue: existingDraft || defaultFieldDefinition(),
        fields: descriptors,
        onSubmit: async (values) => {
            saveParameterCopyFieldDraft(kind, existingDraft, values);
            renderParameterCopyWizard();
        },
    });
}

function saveParameterCopyFieldDraft(kind, existingDraft, values) {
    const context = state.parameterCopyContext;
    if (!context) {
        return;
    }

    const collectionName = kind === "condition" ? "conditionDrafts" : "resultFieldDrafts";
    const collection = context[collectionName];
    const normalizedSourceType = kind === "condition" && values.fieldType === "option"
        ? "list"
        : (values.fieldType === "parameter" ? "manual" : (values.sourceType || "manual"));
    const record = Object.assign(
        existingDraft || {
            draftId: nextParameterCopyDraftId(kind),
            sourceId: null,
        },
        {
            code: normalizeCode(values.code || values.name),
            name: trimText(values.name),
            fieldType: values.fieldType || "text",
            sourceType: normalizedSourceType,
            optionListId: values.fieldType !== "parameter" && normalizedSourceType === "list" ? readInteger(values.optionListId, null) : null,
            dataSourceId: values.fieldType !== "parameter" && normalizedSourceType === "data_source" ? readInteger(values.dataSourceId, null) : null,
            referencedParameterId: values.fieldType === "parameter" ? readInteger(values.referencedParameterId, null) : null,
            required: Boolean(values.required),
            multipleValues: values.fieldType === "option" ? Boolean(values.multipleValues) : false,
            weight: kind === "condition" ? readInteger(values.weight, 0) : 0,
            options: values.fieldType === "option" && normalizedSourceType === "manual" ? parseOptions(values.optionsText) : [],
            optionsText: values.fieldType === "option" && normalizedSourceType === "manual" ? String(values.optionsText || "") : "",
            description: trimNullableText(values.description) || "",
        }
    );

    if (kind === "condition" && record.fieldType === "parameter" && !record.referencedParameterId) {
        throw new Error("Selecione o parametro referenciado na condicao.");
    }

    if (kind === "condition" && record.fieldType === "option" && !record.optionListId) {
        throw new Error("Selecione a lista reutilizavel da condicao.");
    }

    assertParameterCopyDraftCodeIsUnique(collection, record, kind === "condition" ? "condicao" : "campo de resultado");

    const index = collection.findIndex((item) => item.draftId === record.draftId);
    if (index >= 0) {
        collection[index] = record;
    } else {
        collection.push(record);
    }
}

function assertParameterCopyDraftCodeIsUnique(collection, record, label) {
    const duplicated = collection.find((item) => item.draftId !== record.draftId && String(item.code || "").toUpperCase() === String(record.code || "").toUpperCase());
    if (duplicated) {
        throw new Error('Ja existe outro ' + label + ' com o codigo "' + record.code + '" dentro da copia.');
    }
}

function deleteParameterCopyFieldDraft(kind, draftId) {
    const context = state.parameterCopyContext;
    if (!context) {
        return;
    }

    const collectionName = kind === "condition" ? "conditionDrafts" : "resultFieldDrafts";
    context[collectionName] = context[collectionName].filter((item) => item.draftId !== draftId);
    renderParameterCopyWizard();
}

function buildParameterCopyRulePreviews(context) {
    const sourceRules = getRulesByParameter(context.sourceParameterId);
    const remainingSourceConditionIds = new Set(
        context.conditionDrafts
            .filter((draft) => draft.sourceId != null)
            .map((draft) => Number(draft.sourceId))
    );

    return sourceRules.map((rule) => {
        const filteredClauses = Array.isArray(rule.clauses)
            ? rule.clauses.filter((clause) => remainingSourceConditionIds.has(Number(clause.conditionId)))
            : [];

        return {
            rule,
            filteredClauses,
            droppedClauseCount: Array.isArray(rule.clauses) ? rule.clauses.length - filteredClauses.length : 0,
            isSelectable: filteredClauses.length > 0,
        };
    });
}

function normalizeParameterCopySelectedRules(context, previews) {
    const selectableRuleIds = new Set((previews || buildParameterCopyRulePreviews(context))
        .filter((preview) => preview.isSelectable)
        .map((preview) => Number(preview.rule.id)));

    context.selectedRuleIds = context.selectedRuleIds
        .map((item) => Number(item))
        .filter((item) => selectableRuleIds.has(item));
}

function buildParameterCopyRuleList(previews, context) {
    if (!previews.length) {
        return '<div class="mini-empty-state">Nenhuma regra existe no parametro de origem.</div>';
    }

    const sourceConditions = getConditionsByParameter(context.sourceParameterId);
    const sourceOutcomes = getOutcomesByParameter(context.sourceParameterId);
    const selectedIds = new Set(context.selectedRuleIds.map(Number));

    return previews.map((preview) => {
        const sourceOutcome = sourceOutcomes.find((item) => Number(item.id) === Number(preview.rule.outcomeId));
        const notes = [];
        if (preview.droppedClauseCount > 0) {
            notes.push(preview.droppedClauseCount + " clausula(s) serao ignoradas porque a condicao foi removida no passo 2.");
        }
        if (!preview.isSelectable) {
            notes.push("Esta regra nao pode ser copiada porque ficaria sem clausulas.");
        }

        return `
            <article class="copy-rule-item">
                <label>
                    <input type="checkbox" data-copy-rule-checkbox="${Number(preview.rule.id)}" ${selectedIds.has(Number(preview.rule.id)) ? "checked" : ""} ${preview.isSelectable ? "" : "disabled"}>
                    <div>
                        <strong>${htmlEncode(preview.rule.name)}</strong>
                        <span>${htmlEncode((sourceOutcome ? sourceOutcome.name : "Combinacao nao vinculada") + " | " + buildClauseSummaryWithConditions(preview.filteredClauses, sourceConditions))}</span>
                        ${notes.length ? `<span>${htmlEncode(notes.join(" "))}</span>` : ""}
                    </div>
                </label>
            </article>
        `;
    }).join("");
}

function renderParameterCopyStepFour(host, context) {
    const review = buildParameterCopyReviewModel(context);
    context.reviewFieldRefs = [];
    context.reviewRuleClauseRefs = [];

    host.append(`
        <div class="copy-review-stack">
            <section class="copy-step-card">
                <h4>Impactos da revisao</h4>
                <p>Campos novos de resultado precisam receber valor para cada combinacao usada pelas regras selecionadas. Novas condicoes podem permanecer genericas ou receber novas clausulas na copia.</p>
                <div class="copy-note-list">
                    ${buildParameterCopyReviewNotes(review)}
                </div>
            </section>
            ${review.ruleConditionReviews.length ? `
                <section class="copy-step-card">
                    <h4>Revisao das novas condicoes</h4>
                    <p>Para cada regra selecionada, voce pode manter a nova condicao como generica ou incluir uma nova clausula na copia.</p>
                    <div class="copy-review-stack">
                        ${buildParameterCopyReviewRules(review)}
                    </div>
                </section>
            ` : ""}
            <section class="copy-step-card">
                <h4>Combinacoes que serao copiadas</h4>
                <p>Revise os valores copiados do parametro de origem e preencha o que faltar para os novos campos.</p>
                <div class="copy-review-stack">
                    ${buildParameterCopyReviewOutcomes(review)}
                </div>
            </section>
        </div>
    `);

    review.ruleConditionReviews.forEach((ruleReview) => {
        ruleReview.additionalConditionDrafts.forEach((fieldDraft) => {
            mountParameterCopyReviewRuleConditionEditor(context, ruleReview.preview.rule, fieldDraft);
        });
    });

    review.outcomeReviews.forEach((outcomeReview) => {
        outcomeReview.missingFieldDrafts.forEach((fieldDraft) => {
            const slotId = buildParameterCopyReviewSlotId(outcomeReview.sourceOutcome.id, fieldDraft.draftId);
            const slot = $("#" + slotId);
            if (!slot.length) {
                return;
            }

            const key = buildParameterCopyReviewValueKey(outcomeReview.sourceOutcome.id, fieldDraft.draftId);
            const ref = mountTypedInput(slot, fieldDraft, context.reviewValues[key] ?? null, { optionLabel: fieldDraft.required ? null : "Selecione" });
            context.reviewFieldRefs.push({ key, fieldDraft, ref });
        });
    });
}

function buildParameterCopyReviewModel(context) {
    const selectedRulePreviews = buildParameterCopyRulePreviews(context)
        .filter((preview) => preview.isSelectable && context.selectedRuleIds.map(Number).includes(Number(preview.rule.id)));
    const sourceOutcomes = getOutcomesByParameter(context.sourceParameterId);
    const sourceConditions = getConditionsByParameter(context.sourceParameterId);
    const resultFieldDrafts = context.resultFieldDrafts;
    const newConditionDrafts = context.conditionDrafts.filter((draft) => draft.sourceId == null);
    const outcomeIds = [...new Set(selectedRulePreviews.map((preview) => Number(preview.rule.outcomeId)).filter(Boolean))];

    const outcomeReviews = outcomeIds.map((outcomeId) => {
        const sourceOutcome = sourceOutcomes.find((item) => Number(item.id) === outcomeId);
        if (!sourceOutcome) {
            return null;
        }

        const copiedValues = Array.isArray(sourceOutcome.resultValues)
            ? sourceOutcome.resultValues
                .map((entry) => {
                    const fieldDraft = resultFieldDrafts.find((draft) => Number(draft.sourceId) === Number(entry.resultFieldId));
                    return fieldDraft ? { fieldDraft, value: entry.value } : null;
                })
                .filter(Boolean)
            : [];
        const copiedDraftIds = new Set(copiedValues.map((item) => item.fieldDraft.draftId));
        const missingFieldDrafts = resultFieldDrafts.filter((draft) => !copiedDraftIds.has(draft.draftId));
        const droppedFieldCount = Array.isArray(sourceOutcome.resultValues)
            ? sourceOutcome.resultValues.filter((entry) => !resultFieldDrafts.some((draft) => Number(draft.sourceId) === Number(entry.resultFieldId))).length
            : 0;

        return {
            sourceOutcome,
            copiedValues,
            missingFieldDrafts,
            droppedFieldCount,
        };
    }).filter(Boolean);

    return {
        selectedRulePreviews,
        sourceConditions,
        newConditionDrafts,
        ruleConditionReviews: newConditionDrafts.length && selectedRulePreviews.length
            ? selectedRulePreviews.map((preview) => ({
                preview,
                additionalConditionDrafts: newConditionDrafts,
            }))
            : [],
        outcomeReviews,
    };
}

function buildParameterCopyReviewNotes(review) {
    const notes = [];
    if (!review.selectedRulePreviews.length) {
        notes.push("<span>Nenhuma regra foi marcada para copia. O assistente criara apenas o parametro, as condicoes e os campos.</span>");
    }
    if (review.newConditionDrafts.length) {
        notes.push("<span><strong>Novas condicoes:</strong> " + htmlEncode(review.newConditionDrafts.map((item) => item.name).join(", ")) + ". No quadro abaixo voce pode manter cada uma como generica ou adicionar novas clausulas nas regras copiadas.</span>");
    }
    if (review.selectedRulePreviews.some((preview) => preview.droppedClauseCount > 0)) {
        notes.push("<span><strong>Clausulas removidas:</strong> regras selecionadas terao as clausulas das condicoes excluidas desconsideradas na copia.</span>");
    }
    if (review.outcomeReviews.some((item) => item.missingFieldDrafts.length > 0)) {
        notes.push("<span><strong>Campos sem valor de origem:</strong> preencha abaixo os valores faltantes para cada combinacao.</span>");
    }
    if (!notes.length) {
        notes.push("<span>Todos os dados necessarios para a copia ja estao resolvidos.</span>");
    }
    return notes.join("");
}

function buildParameterCopyReviewRules(review) {
    if (!review.ruleConditionReviews.length) {
        return '<div class="mini-empty-state">Nenhuma nova condicao precisa ser revisada.</div>';
    }

    return review.ruleConditionReviews.map((ruleReview) => `
        <article class="copy-review-item">
            <strong>${htmlEncode(ruleReview.preview.rule.name)}</strong>
            <span>${htmlEncode(buildClauseSummaryWithConditions(ruleReview.preview.filteredClauses, review.sourceConditions))}</span>
            <div class="copy-rule-condition-grid">
                ${ruleReview.additionalConditionDrafts.map((fieldDraft) => `
                    <section class="copy-rule-condition-card">
                        <label class="parameter-copy-rule-toggle">
                            <input type="checkbox" id="${buildParameterCopyReviewRuleConditionElementId(ruleReview.preview.rule.id, fieldDraft.draftId, "enabled")}">
                            <span>Aplicar condicao "${htmlEncode(fieldDraft.name)}"</span>
                        </label>
                        <span>${htmlEncode(buildParameterCopyFieldDraftSummary(fieldDraft, "condition"))}</span>
                        <div class="copy-review-grid">
                            <label class="field-block">
                                <span>Operador</span>
                                <input id="${buildParameterCopyReviewRuleConditionElementId(ruleReview.preview.rule.id, fieldDraft.draftId, "operator")}">
                            </label>
                            <label class="field-block">
                                <span>Valor esperado</span>
                                <div id="${buildParameterCopyReviewRuleConditionElementId(ruleReview.preview.rule.id, fieldDraft.draftId, "value")}"></div>
                            </label>
                        </div>
                    </section>
                `).join("")}
            </div>
        </article>
    `).join("");
}

function buildParameterCopyReviewOutcomes(review) {
    if (!review.outcomeReviews.length) {
        return '<div class="mini-empty-state">Nenhuma combinacao precisa ser copiada nesta revisao.</div>';
    }

    return review.outcomeReviews.map((outcomeReview) => `
        <article class="copy-review-item">
            <strong>${htmlEncode(outcomeReview.sourceOutcome.name)}</strong>
            <span>${htmlEncode(outcomeReview.sourceOutcome.code || "Sem codigo")}</span>
            <span>${htmlEncode(outcomeReview.copiedValues.length ? buildOutcomeSummaryWithFields(outcomeReview.copiedValues.map((item) => ({ resultFieldId: item.fieldDraft.draftId, value: item.value })), outcomeReview.copiedValues.map((item) => Object.assign({}, item.fieldDraft, { id: item.fieldDraft.draftId }))) : "Nenhum valor reaproveitado da origem.")}</span>
            ${outcomeReview.droppedFieldCount > 0 ? `<span>${htmlEncode(String(outcomeReview.droppedFieldCount) + " campo(s) da combinacao de origem foram descartados porque sairam da copia.")}</span>` : ""}
            ${outcomeReview.missingFieldDrafts.length ? `
                <div class="copy-review-grid">
                    ${outcomeReview.missingFieldDrafts.map((fieldDraft) => `
                        <label class="field-block">
                            <span>${htmlEncode(fieldDraft.name)}${fieldDraft.required ? " *" : ""}</span>
                            <div id="${buildParameterCopyReviewSlotId(outcomeReview.sourceOutcome.id, fieldDraft.draftId)}"></div>
                        </label>
                    `).join("")}
                </div>
            ` : ""}
        </article>
    `).join("");
}

function buildParameterCopyReviewSlotId(outcomeId, draftId) {
    return "parameter-copy-review-" + String(outcomeId) + "-" + String(draftId).replace(/[^a-zA-Z0-9_-]/g, "_");
}

function buildParameterCopyReviewValueKey(outcomeId, draftId) {
    return String(outcomeId) + "::" + String(draftId);
}

function buildParameterCopyRuleConditionKey(ruleId, draftId) {
    return String(ruleId) + "::" + String(draftId);
}

function buildParameterCopyReviewRuleConditionElementId(ruleId, draftId, part) {
    return "parameter-copy-rule-" + String(ruleId).replace(/[^a-zA-Z0-9_-]/g, "_")
        + "-" + String(draftId).replace(/[^a-zA-Z0-9_-]/g, "_")
        + "-" + String(part).replace(/[^a-zA-Z0-9_-]/g, "_");
}

function mountParameterCopyReviewRuleConditionEditor(context, rule, fieldDraft) {
    const key = buildParameterCopyRuleConditionKey(rule.id, fieldDraft.draftId);
    const storedState = context.reviewRuleValues[key] || { enabled: false, operator: "equals", value: null };
    const enabledInput = $("#" + buildParameterCopyReviewRuleConditionElementId(rule.id, fieldDraft.draftId, "enabled"));
    const operatorInput = $("#" + buildParameterCopyReviewRuleConditionElementId(rule.id, fieldDraft.draftId, "operator"));
    const valueSlot = $("#" + buildParameterCopyReviewRuleConditionElementId(rule.id, fieldDraft.draftId, "value"));

    if (!enabledInput.length || !operatorInput.length || !valueSlot.length) {
        return;
    }

    const availableOperators = getOperatorsForField(fieldDraft);
    operatorInput.kendoDropDownList({
        dataTextField: "label",
        dataValueField: "value",
        dataSource: availableOperators,
    });

    const operatorWidget = operatorInput.data("kendoDropDownList");
    const nextOperator = availableOperators.some((item) => item.value === storedState.operator)
        ? storedState.operator
        : (availableOperators[0] ? availableOperators[0].value : "equals");
    operatorWidget.value(nextOperator);
    enabledInput.prop("checked", Boolean(storedState.enabled));

    const ref = {
        key,
        fieldDraft,
        enabledInput,
        operatorWidget,
        valueSlot,
        valueRef: null,
    };

    const rerender = () => {
        syncParameterCopyReviewRuleConditionRef(context, ref);
        const currentState = context.reviewRuleValues[key] || { enabled: false, operator: "equals", value: null };

        valueSlot.empty();
        if (!currentState.enabled) {
            operatorWidget.enable(false);
            valueSlot.text("Regra permanece generica para esta condicao.");
            ref.valueRef = null;
            return;
        }

        operatorWidget.enable(true);
        if (currentState.operator === "is_true" || currentState.operator === "is_false") {
            valueSlot.text("Este operador nao precisa de valor.");
            ref.valueRef = null;
            return;
        }

        ref.valueRef = mountTypedInput(valueSlot, fieldDraft, currentState.value == null ? null : currentState.value, {
            optionLabel: fieldDraft.required ? null : "Selecione",
            multiple: Boolean(fieldDraft.multipleValues),
        });
    };

    enabledInput.on("change", rerender);
    operatorWidget.bind("change", rerender);
    context.reviewRuleClauseRefs.push(ref);
    rerender();
}

function syncParameterCopyReviewRuleConditionRef(context, ref) {
    if (!ref) {
        return;
    }

    const previous = context.reviewRuleValues[ref.key] || { enabled: false, operator: "equals", value: null };
    context.reviewRuleValues[ref.key] = {
        enabled: ref.enabledInput ? ref.enabledInput.is(":checked") : previous.enabled,
        operator: ref.operatorWidget ? (ref.operatorWidget.value() || previous.operator || "equals") : (previous.operator || "equals"),
        value: ref.valueRef ? readTypedFieldValue(ref.valueRef) : previous.value,
    };
}

function syncParameterCopyCurrentStepState() {
    const context = state.parameterCopyContext;
    if (!context) {
        return;
    }

    if (context.step === 1) {
        const sourceWidget = $("#parameterCopySourceSelector").data("kendoDropDownList");
        const deactivationWidget = $("#parameterCopyDeactivationDateInput").data("kendoDatePicker");
        const descriptionWidget = $("#parameterCopyDescriptionInput").data("kendoTextArea");

        context.sourceParameterId = readInteger(sourceWidget ? sourceWidget.value() : context.sourceParameterId, context.sourceParameterId);
        context.parameterDraft = {
            code: trimText($("#parameterCopyCodeInput").data("kendoTextBox").value()),
            name: trimText($("#parameterCopyNameInput").data("kendoTextBox").value()),
            parameterGroupId: readInteger($("#parameterCopyGroupInput").data("kendoDropDownList").value(), null),
            deactivationDate: deactivationWidget && deactivationWidget.value() ? kendo.toString(deactivationWidget.value(), "yyyy-MM-dd") : null,
            description: trimNullableText(descriptionWidget ? descriptionWidget.value() : "") || "",
        };
    }

    if (context.step === 4) {
        context.reviewFieldRefs.forEach((entry) => {
            context.reviewValues[entry.key] = readTypedFieldValue(entry.ref);
        });
        context.reviewRuleClauseRefs.forEach((entry) => {
            syncParameterCopyReviewRuleConditionRef(context, entry);
        });
    }
}

function moveParameterCopyWizard(delta) {
    const context = state.parameterCopyContext;
    if (!context) {
        return;
    }

    syncParameterCopyCurrentStepState();
    if (delta > 0 && context.step === 1) {
        validateParameterCopyStepOne(context);
    }

    context.step = Math.max(1, Math.min(4, context.step + delta));
    renderParameterCopyWizard();
}

function validateParameterCopyStepOne(context) {
    if (!context.sourceParameterId) {
        throw new Error("Selecione o parametro que deseja copiar.");
    }
    if (!trimText(context.parameterDraft.code)) {
        throw new Error("Informe o codigo do novo parametro.");
    }
    if (!trimText(context.parameterDraft.name)) {
        throw new Error("Informe o nome do novo parametro.");
    }
}

async function finishParameterCopyWizard() {
    const context = state.parameterCopyContext;
    if (!context) {
        return;
    }

    syncParameterCopyCurrentStepState();
    validateParameterCopyStepOne(context);
    await executeParameterCopyWizard(context);
}

async function executeParameterCopyWizard(context) {
    const review = buildParameterCopyReviewModel(context);
    validateParameterCopyReview(context, review);

    const createdParameter = await state.api.createParameter({
        code: normalizeCode(context.parameterDraft.code || context.parameterDraft.name),
        name: trimText(context.parameterDraft.name),
        parameterGroup: context.parameterDraft.parameterGroupId ? buildResourceIri(runtimeConfig.apiBaseUrl, "parameter_groups", context.parameterDraft.parameterGroupId) : null,
        deactivationDate: context.parameterDraft.deactivationDate || null,
        description: trimNullableText(context.parameterDraft.description),
    });

    const createdParameterId = Number(createdParameter.id);
    const parameterIri = buildResourceIri(runtimeConfig.apiBaseUrl, "parameters", createdParameterId);
    const createdConditionIdsBySourceId = new Map();
    const createdConditionIdsByDraftId = new Map();
    const createdResultFieldIdsByDraftId = new Map();
    const createdOutcomeIdsBySourceId = new Map();

    for (const draft of context.conditionDrafts) {
        const createdCondition = await state.api.createCondition(serializeFieldDefinition(draft, createdParameterId, { includeWeight: true, includeMultipleValues: true, allowParameterType: true }));
        createdConditionIdsByDraftId.set(String(draft.draftId), Number(createdCondition.id));
        if (draft.sourceId != null) {
            createdConditionIdsBySourceId.set(Number(draft.sourceId), Number(createdCondition.id));
        }
    }

    for (const draft of context.resultFieldDrafts) {
        const createdResultField = await state.api.createResultField(serializeFieldDefinition(draft, createdParameterId, { includeMultipleValues: true, allowParameterType: false }));
        createdResultFieldIdsByDraftId.set(String(draft.draftId), Number(createdResultField.id));
    }

    for (const outcomeReview of review.outcomeReviews) {
        const resultValues = [];

        outcomeReview.copiedValues.forEach((entry) => {
            const targetResultFieldId = createdResultFieldIdsByDraftId.get(String(entry.fieldDraft.draftId));
            if (targetResultFieldId) {
                resultValues.push({
                    resultFieldId: targetResultFieldId,
                    value: entry.value,
                });
            }
        });

        outcomeReview.missingFieldDrafts.forEach((fieldDraft) => {
            const key = buildParameterCopyReviewValueKey(outcomeReview.sourceOutcome.id, fieldDraft.draftId);
            const rawValue = context.reviewValues[key];
            if (isEmptyEvaluationValue(rawValue, fieldDraft.fieldType)) {
                return;
            }

            const targetResultFieldId = createdResultFieldIdsByDraftId.get(String(fieldDraft.draftId));
            if (targetResultFieldId) {
                resultValues.push({
                    resultFieldId: targetResultFieldId,
                    value: serializeTypedValue(fieldDraft.fieldType, rawValue),
                });
            }
        });

        const createdOutcome = await state.api.createOutcome({
            parameter: parameterIri,
            code: outcomeReview.sourceOutcome.code,
            name: outcomeReview.sourceOutcome.name,
            description: outcomeReview.sourceOutcome.description,
            resultValues,
        });
        createdOutcomeIdsBySourceId.set(Number(outcomeReview.sourceOutcome.id), Number(createdOutcome.id));
    }

    for (const preview of review.selectedRulePreviews) {
        const clauses = preview.filteredClauses
            .map((clause) => ({
                conditionId: createdConditionIdsBySourceId.get(Number(clause.conditionId)),
                operator: clause.operator,
                comparisonValue: clause.comparisonValue,
            }))
            .filter((clause) => clause.conditionId);

        review.newConditionDrafts.forEach((fieldDraft) => {
            const key = buildParameterCopyRuleConditionKey(preview.rule.id, fieldDraft.draftId);
            const ruleConditionReview = context.reviewRuleValues[key];
            if (!ruleConditionReview || !ruleConditionReview.enabled) {
                return;
            }

            const targetConditionId = createdConditionIdsByDraftId.get(String(fieldDraft.draftId));
            if (!targetConditionId) {
                return;
            }

            clauses.push({
                conditionId: targetConditionId,
                operator: ruleConditionReview.operator || "equals",
                comparisonValue: ruleConditionReview.operator === "is_true" || ruleConditionReview.operator === "is_false"
                    ? null
                    : serializeTypedValue(fieldDraft.fieldType, ruleConditionReview.value),
            });
        });

        await state.api.createRule({
            parameter: parameterIri,
            name: preview.rule.name,
            description: trimNullableText(preview.rule.description),
            priority: normalizeManualPriority(preview.rule.priority),
            active: Boolean(preview.rule.active),
            validFrom: preview.rule.validFrom,
            validUntil: preview.rule.validUntil || null,
            outcome: buildResourceIri(runtimeConfig.apiBaseUrl, "outcomes", createdOutcomeIdsBySourceId.get(Number(preview.rule.outcomeId))),
            clauses,
        });
    }

    await refreshAllData();
    state.currentParameterId = createdParameterId;
    persistActiveParameter();
    renderApplication();
    closeParameterCopyWizard();
    notify("Parametro copiado com sucesso.", "success");
}

function validateParameterCopyReview(context, review) {
    review.selectedRulePreviews.forEach((preview) => {
        if (!preview.isSelectable) {
            throw new Error('A regra "' + preview.rule.name + '" ficaria sem clausulas depois das exclusoes do passo 2.');
        }
    });

    review.ruleConditionReviews.forEach((ruleReview) => {
        ruleReview.additionalConditionDrafts.forEach((fieldDraft) => {
            const key = buildParameterCopyRuleConditionKey(ruleReview.preview.rule.id, fieldDraft.draftId);
            const ruleConditionReview = context.reviewRuleValues[key];
            if (!ruleConditionReview || !ruleConditionReview.enabled) {
                return;
            }

            const operator = ruleConditionReview.operator || "equals";
            if (operator === "is_true" || operator === "is_false") {
                return;
            }

            if (isEmptyEvaluationValue(ruleConditionReview.value, fieldDraft.fieldType)) {
                throw new Error('Informe um valor para a nova condicao "' + fieldDraft.name + '" na regra "' + ruleReview.preview.rule.name + '".');
            }
        });
    });

    review.outcomeReviews.forEach((outcomeReview) => {
        let totalValues = outcomeReview.copiedValues.length;

        outcomeReview.missingFieldDrafts.forEach((fieldDraft) => {
            const key = buildParameterCopyReviewValueKey(outcomeReview.sourceOutcome.id, fieldDraft.draftId);
            const rawValue = context.reviewValues[key];
            if (isEmptyEvaluationValue(rawValue, fieldDraft.fieldType)) {
                if (fieldDraft.required) {
                    throw new Error('Informe um valor para o campo de resultado "' + fieldDraft.name + '" na combinacao "' + outcomeReview.sourceOutcome.name + '".');
                }
                return;
            }

            totalValues += 1;
        });

        if (review.selectedRulePreviews.length && totalValues === 0) {
            throw new Error('A combinacao "' + outcomeReview.sourceOutcome.name + '" ficaria sem valores de resultado depois das alteracoes da copia.');
        }
    });
}

function openConditionEditor(condition) {
    if (condition === null) {
        return;
    }

    const parameter = requireCurrentParameter(0);
    if (!parameter) {
        return;
    }

    openGenericEditor({
        title: condition ? "Editar condicao" : "Nova condicao",
        initialValue: condition || defaultFieldDefinition(),
        fields: buildFieldDefinitionDescriptors("condicao", { fieldTypes: FIELD_TYPES, includeWeight: true, includeMultipleValues: true, includeDependencies: true, editingId: condition ? condition.id : null, requiredLabel: "Preenchimento obrigatorio", forceOptionSourceList: true }),
        onSubmit: async (values) => {
            const payload = serializeFieldDefinition(values, parameter.id, { includeWeight: true, includeMultipleValues: true, includeDependencies: true, allowParameterType: true, forceOptionSourceList: true });
            if (condition) {
                await state.api.updateCondition(condition.id, payload);
                await refreshAndRender("Condicao atualizada.");
            } else {
                await state.api.createCondition(payload);
                await refreshAndRender("Condicao criada.");
            }
        },
    });
}

async function saveConditionFromValues(condition, values) {
    const parameter = requireCurrentParameter(0);
    if (!parameter) {
        throw new Error("Cadastre ou selecione um parametro antes de continuar.");
    }

    const payload = serializeFieldDefinition(values, parameter.id, {
        includeWeight: true,
        includeMultipleValues: true,
        includeDependencies: true,
        allowParameterType: true,
        forceOptionSourceList: true,
    });

    if (condition) {
        await state.api.updateCondition(condition.id, payload);
    } else {
        await state.api.createCondition(payload);
    }
}

async function deleteCondition(condition) {
    if (!condition) {
        return false;
    }

    if (!window.confirm('Excluir a condicao "' + condition.name + '"?')) {
        return false;
    }

    await state.api.deleteCondition(condition.id);
    await refreshAndRender("Condicao removida.");
    return true;
}

function openOptionListEditor(optionList) {
    if (optionList === null) {
        return;
    }

    openGenericEditor({
        title: optionList ? "Editar lista" : "Nova lista",
        initialValue: optionList || { code: "", name: "", description: "" },
        fields: [
            { name: "code", label: "Codigo", type: "text", required: true },
            { name: "name", label: "Nome", type: "text", required: true },
            { name: "description", label: "Descricao", type: "textarea", width: "full", rows: 4 },
        ],
        onSubmit: async (values) => {
            const payload = {
                code: normalizeCode(values.code || values.name),
                name: trimText(values.name),
                description: trimNullableText(values.description),
            };

            if (optionList) {
                await state.api.updateOptionList(optionList.id, payload);
                await refreshAndRender("Lista atualizada.");
            } else {
                await state.api.createOptionList(payload);
                await refreshAndRender("Lista criada.");
            }
        },
    });
}

function optionListFields() {
    return [
        { name: "code", label: "Codigo", type: "text", required: true },
        { name: "name", label: "Nome", type: "text", required: true },
        { name: "description", label: "Descricao", type: "textarea", width: "full", rows: 4 },
    ];
}

async function saveOptionListFromValues(optionList, values) {
    const payload = {
        code: normalizeCode(values.code || values.name),
        name: trimText(values.name),
        description: trimNullableText(values.description),
    };

    if (optionList) {
        await state.api.updateOptionList(optionList.id, payload);
    } else {
        await state.api.createOptionList(payload);
    }
}

function openListItemsWindow(optionList) {
    if (optionList === null) {
        return;
    }

    state.listItemsContext.listId = Number(optionList.id);
    $("#listItemsWindowTitle").text("Itens da lista " + optionList.name);
    $("#listItemsWindowSubtitle").text("Os itens podem ser reaproveitados por condicoes e campos de resultado de qualquer parametro.");
    refreshListItemsGrid();
    state.windows.listItemsWindow.center().open();
}

async function deleteOptionList(optionList) {
    if (!optionList) {
        return false;
    }

    if (!window.confirm('Excluir a lista "' + optionList.name + '"?')) {
        return false;
    }

    await state.api.deleteOptionList(optionList.id);
    if (Number(state.listItemsContext.listId) === Number(optionList.id)) {
        state.listItemsContext.listId = null;
        state.windows.listItemsWindow.close();
    }
    await refreshAndRender("Lista removida.");
    return true;
}

function openOptionListItemEditor(item) {
    if (item === null) {
        return;
    }

    const optionListId = state.listItemsContext.listId;
    if (!optionListId) {
        notify("Abra a janela de itens a partir de uma lista antes de continuar.", "warning");
        return;
    }

    openGenericEditor({
        title: item ? "Editar item da lista" : "Novo item da lista",
        initialValue: item || { code: "", label: "", value: "", parentValue: "", sortOrder: 0, active: true },
        fields: [
            { name: "code", label: "Codigo", type: "text", required: true },
            { name: "label", label: "Rotulo", type: "text", required: true },
            { name: "value", label: "Valor", type: "text", required: true },
            { name: "parentValue", label: "Valor pai", type: "text", helpText: "Use para validar dependencia entre condicoes. Ex.: cidade com valor pai MG." },
            { name: "sortOrder", label: "Ordem", type: "number", min: 0, decimals: 0, defaultValue: 0 },
            { name: "active", label: "Ativo", type: "checkbox", defaultValue: true },
        ],
        onSubmit: async (values) => {
            const payload = {
                optionList: buildResourceIri(runtimeConfig.apiBaseUrl, "option_lists", optionListId),
                code: normalizeCode(values.code || values.label),
                label: trimText(values.label),
                value: trimText(values.value),
                parentValue: trimNullableText(values.parentValue),
                sortOrder: Number(values.sortOrder || 0),
                active: Boolean(values.active),
            };

            if (item) {
                await state.api.updateOptionListItem(item.id, payload);
                await refreshAndRender("Item da lista atualizado.");
            } else {
                await state.api.createOptionListItem(payload);
                await refreshAndRender("Item da lista criado.");
            }

            state.windows.listItemsWindow.center().open();
        },
    });
}

function optionListItemFields() {
    return [
        { name: "code", label: "Codigo", type: "text", required: true },
        { name: "label", label: "Rotulo", type: "text", required: true },
        { name: "value", label: "Valor", type: "text", required: true },
        { name: "parentValue", label: "Valor pai", type: "text", helpText: "Use para validar dependencia entre condicoes. Ex.: cidade com valor pai MG." },
        { name: "sortOrder", label: "Ordem", type: "number", min: 0, decimals: 0, defaultValue: 0 },
        { name: "active", label: "Ativo", type: "checkbox", defaultValue: true },
    ];
}

async function saveOptionListItemFromValues(item, values) {
    const optionListId = item && item.optionListId ? Number(item.optionListId) : getPageOptionListId();
    if (!optionListId) {
        throw new Error("Selecione a lista antes de manter itens.");
    }

    const payload = {
        optionList: buildResourceIri(runtimeConfig.apiBaseUrl, "option_lists", optionListId),
        code: normalizeCode(values.code || values.label),
        label: trimText(values.label),
        value: trimText(values.value),
        parentValue: trimNullableText(values.parentValue),
        sortOrder: Number(values.sortOrder || 0),
        active: Boolean(values.active),
    };

    if (item) {
        await state.api.updateOptionListItem(item.id, payload);
    } else {
        await state.api.createOptionListItem(payload);
    }
}

async function deleteOptionListItem(item) {
    if (!item) {
        return false;
    }

    if (!window.confirm('Excluir o item "' + item.label + '"?')) {
        return false;
    }

    await state.api.deleteOptionListItem(item.id);
    await refreshAndRender("Item da lista removido.");
    if (state.windows.listItemsWindow) {
        state.windows.listItemsWindow.center().open();
    }
    return true;
}

function openResultFieldEditor(resultField) {
    if (resultField === null) {
        return;
    }

    const parameter = requireCurrentParameter(1);
    if (!parameter) {
        return;
    }

    openGenericEditor({
        title: resultField ? "Editar campo de resultado" : "Novo campo de resultado",
        initialValue: resultField || defaultFieldDefinition(),
        fields: buildFieldDefinitionDescriptors("campo de resultado", { fieldTypes: RESULT_FIELD_TYPES, includeMultipleValues: true }),
        onSubmit: async (values) => {
            const payload = serializeFieldDefinition(values, parameter.id, { includeMultipleValues: true, allowParameterType: false });
            if (resultField) {
                await state.api.updateResultField(resultField.id, payload);
                await refreshAndRender("Campo de resultado atualizado.");
            } else {
                await state.api.createResultField(payload);
                await refreshAndRender("Campo de resultado criado.");
            }
        },
    });
}

async function saveResultFieldFromValues(resultField, values) {
    const parameter = requireCurrentParameter(1);
    if (!parameter) {
        throw new Error("Cadastre ou selecione um parametro antes de continuar.");
    }

    const payload = serializeFieldDefinition(values, parameter.id, { includeMultipleValues: true, allowParameterType: false });
    if (resultField) {
        await state.api.updateResultField(resultField.id, payload);
    } else {
        await state.api.createResultField(payload);
    }
}

async function deleteResultField(resultField) {
    if (!resultField) {
        return false;
    }

    if (!window.confirm('Excluir o campo de resultado "' + resultField.name + '"?')) {
        return false;
    }

    await state.api.deleteResultField(resultField.id);
    await refreshAndRender("Campo de resultado removido.");
    return true;
}

function openOutcomeEditor(outcome) {
    if (outcome === null) {
        return;
    }

    const parameter = requireCurrentParameter(1);
    if (!parameter) {
        return;
    }

    const resultFields = getResultFields();
    if (!resultFields.length) {
        notify("Cadastre ao menos um campo de resultado antes de criar combinacoes.", "warning");
        state.tabStrip.select(1);
        return;
    }

    state.outcomeEditorContext.editingId = outcome ? Number(outcome.id) : null;
    state.outcomeEditorContext.widgets = [];

    $("#outcomeCodeInput").data("kendoTextBox").value(outcome ? outcome.code : "");
    $("#outcomeNameInput").data("kendoTextBox").value(outcome ? outcome.name : "");
    $("#outcomeDescriptionInput").data("kendoTextArea").value(outcome ? outcome.description || "" : "");

    renderOutcomeResultValues(outcome);
    state.windows.outcomeEditor.title(outcome ? "Editar combinacao" : "Nova combinacao");
    state.windows.outcomeEditor.center().open();
}

function renderOutcomeResultValues(outcome) {
    const container = $("#outcomeResultValuesContainer");
    container.empty();
    state.outcomeEditorContext.widgets = [];

    const existingValues = new Map((outcome && Array.isArray(outcome.resultValues) ? outcome.resultValues : []).map((item) => [Number(item.resultFieldId), item.value]));

    getResultFields().forEach((resultField) => {
        const row = $('<div class="result-value-row"></div>');
        const meta = $('<div class="result-value-meta"></div>');
        meta.append($('<strong></strong>').text(resultField.name + (resultField.required ? " (obrigatorio)" : "")));
        meta.append($('<small></small>').text(resultField.code + " | " + getFieldTypeLabel(resultField.fieldType) + " | " + buildSourceLabel(resultField) + (resultField.multipleValues ? " | multiplos valores" : "")));

        const inputHost = $('<div class="field-block"></div>');
        inputHost.append('<span>Valor</span>');
        const slot = $('<div></div>');
        inputHost.append(slot);

        row.append(meta, inputHost);
        container.append(row);

        const initialValue = existingValues.has(Number(resultField.id)) ? existingValues.get(Number(resultField.id)) : null;
        const fieldRef = mountTypedInput(slot, resultField, initialValue, { multiple: Boolean(resultField.multipleValues) });
        state.outcomeEditorContext.widgets.push({ resultField, fieldRef });
    });
}

async function saveOutcomeEditor() {
    const parameter = requireCurrentParameter(1);
    if (!parameter) {
        return;
    }

    if (state.page === "outcome-form") {
        requireCrudFormEditing("outcome");
    }

    const name = trimText($("#outcomeNameInput").data("kendoTextBox").value());
    if (!name) {
        throw new Error("Informe o nome da combinacao.");
    }

    const payload = {
        parameter: buildResourceIri(runtimeConfig.apiBaseUrl, "parameters", parameter.id),
        code: normalizeCode($("#outcomeCodeInput").data("kendoTextBox").value() || name),
        name,
        description: trimNullableText($("#outcomeDescriptionInput").data("kendoTextArea").value()),
        resultValues: [],
    };

    state.outcomeEditorContext.widgets.forEach(({ resultField, fieldRef }) => {
        const value = readTypedFieldValue(fieldRef);
        if (isEmptyEvaluationValue(value, resultField.fieldType)) {
            if (resultField.required) {
                throw new Error('Informe o valor do campo de resultado "' + resultField.name + '".');
            }
            return;
        }

        payload.resultValues.push({
            resultFieldId: Number(resultField.id),
            value: serializeTypedValue(resultField.fieldType, value),
        });
    });

    if (state.outcomeEditorContext.editingId) {
        await state.api.updateOutcome(state.outcomeEditorContext.editingId, payload);
        await refreshAndRender("Combinacao atualizada.");
    } else {
        await state.api.createOutcome(payload);
        await refreshAndRender("Combinacao criada.");
    }

    if (state.page === "outcome-form") {
        navigateToOutcomeList();
        return;
    }

    state.windows.outcomeEditor.close();
}

async function deleteOutcome(outcome) {
    if (!outcome) {
        return false;
    }

    if (!window.confirm('Excluir a combinacao "' + outcome.name + '"?')) {
        return false;
    }

    await state.api.deleteOutcome(outcome.id);
    await refreshAndRender("Combinacao removida.");
    return true;
}

function openValidationRuleEditor(validationRule) {
    if (validationRule === null) {
        return;
    }

    const parameter = requireCurrentParameter(2);
    if (!parameter) {
        return;
    }

    state.validationRuleEditorContext.editingId = validationRule ? Number(validationRule.id) : null;
    $("#validationRuleCodeInput").data("kendoTextBox").value(validationRule ? validationRule.code : "");
    $("#validationRuleNameInput").data("kendoTextBox").value(validationRule ? validationRule.name : "");
    $("#validationRuleAllowedValuesInput").data("kendoTextBox").value(validationRule ? (validationRule.allowedValues || []).join(", ") : "");
    $("#validationRuleMessageInput").data("kendoTextBox").value(validationRule ? validationRule.message || "" : "");
    $("#validationRuleDescriptionInput").data("kendoTextArea").value(validationRule ? validationRule.description || "" : "");
    $("#validationRuleActiveInput").data("kendoSwitch").check(validationRule ? Boolean(validationRule.active) : true);
    $("#validationRuleTargetTypeInput").data("kendoDropDownList").value(validationRule ? validationRule.targetType || "condition" : "condition");
    refreshValidationRuleTargetFieldOptions();
    $("#validationRuleTargetFieldInput").data("kendoDropDownList").value(validationRule ? String(validationRule.targetFieldId || "") : "");
    renderValidationCriteriaRows(validationRule ? validationRule.criteria || [] : []);
    state.windows.validationRuleEditor.title(validationRule ? "Editar validacao" : "Nova validacao");
    state.windows.validationRuleEditor.center().open();
}

function refreshValidationRuleTargetFieldOptions() {
    const targetTypeWidget = $("#validationRuleTargetTypeInput").data("kendoDropDownList");
    const targetFieldWidget = $("#validationRuleTargetFieldInput").data("kendoDropDownList");
    if (!targetTypeWidget || !targetFieldWidget) {
        return;
    }

    const targetType = targetTypeWidget.value() || "condition";
    const options = getValidationFieldOptions(targetType);
    const currentValue = targetFieldWidget.value();
    targetFieldWidget.setDataSource(new kendo.data.DataSource({ data: options }));
    if (options.some((item) => String(item.value) === String(currentValue))) {
        targetFieldWidget.value(currentValue);
    }
}

function renderValidationCriteriaRows(criteria) {
    const container = $("#validationRuleCriteriaContainer");
    container.empty();
    state.validationRuleEditorContext.rows = [];

    const rows = Array.isArray(criteria) && criteria.length ? criteria : [{ sourceType: "condition", sourceId: null, operator: "equals", value: "" }];
    rows.forEach((criterion) => addValidationCriterionRow(criterion));
}

function addValidationCriterionRow(criterion = {}) {
    const container = $("#validationRuleCriteriaContainer");
    const row = $('<div class="clause-row"></div>');
    const sourceTypeSlot = $('<input>');
    const sourceFieldSlot = $('<input>');
    const operatorSlot = $('<input>');
    const valueSlot = $('<input>');
    const removeButton = $('<button type="button">Remover</button>');

    row.append(wrapInlineField("Origem", sourceTypeSlot));
    row.append(wrapInlineField("Campo", sourceFieldSlot));
    row.append(wrapInlineField("Operador", operatorSlot));
    row.append(wrapInlineField("Valor", valueSlot));
    row.append($('<div class="clause-actions"></div>').append(removeButton));
    container.append(row);

    sourceTypeSlot.kendoDropDownList({
        dataTextField: "label",
        dataValueField: "value",
        dataSource: VALIDATION_FIELD_TYPES,
        change: () => refreshValidationCriterionFieldOptions(row),
    });
    sourceFieldSlot.kendoDropDownList({
        optionLabel: "Selecione",
        dataTextField: "label",
        dataValueField: "value",
        dataSource: [],
        change: () => refreshValidationCriterionOperators(row),
    });
    operatorSlot.kendoDropDownList({
        dataTextField: "label",
        dataValueField: "value",
        dataSource: OPERATORS,
        change: () => refreshValidationCriterionValueState(row),
    });
    valueSlot.kendoTextBox();
    removeButton.kendoButton({ icon: "trash", click: () => row.remove() });

    row.data("sourceTypeWidget", sourceTypeSlot.data("kendoDropDownList"));
    row.data("sourceFieldWidget", sourceFieldSlot.data("kendoDropDownList"));
    row.data("operatorWidget", operatorSlot.data("kendoDropDownList"));
    row.data("valueWidget", valueSlot.data("kendoTextBox"));
    row.data("valueWrapper", valueSlot.closest(".field-block"));

    row.data("sourceTypeWidget").value(criterion.sourceType || "condition");
    refreshValidationCriterionFieldOptions(row);
    row.data("sourceFieldWidget").value(criterion.sourceId != null ? String(criterion.sourceId) : "");
    refreshValidationCriterionOperators(row);
    row.data("operatorWidget").value(criterion.operator || "equals");
    row.data("valueWidget").value(criterion.value != null ? criterion.value : "");
    refreshValidationCriterionValueState(row);
    if (state.page === "validation-rule-form") {
        updateValidationRuleFormState();
    }
}

function wrapInlineField(label, input) {
    const wrapper = $('<label class="field-block compact"></label>');
    wrapper.append($('<span></span>').text(label));
    wrapper.append(input);
    return wrapper;
}

function refreshValidationCriterionFieldOptions(row) {
    const sourceType = row.data("sourceTypeWidget").value() || "condition";
    const fieldWidget = row.data("sourceFieldWidget");
    const currentValue = fieldWidget.value();
    const options = getValidationFieldOptions(sourceType);
    fieldWidget.setDataSource(new kendo.data.DataSource({ data: options }));
    if (options.some((item) => String(item.value) === String(currentValue))) {
        fieldWidget.value(currentValue);
    }
    refreshValidationCriterionOperators(row);
}

function refreshValidationCriterionOperators(row) {
    const sourceType = row.data("sourceTypeWidget").value() || "condition";
    const sourceId = Number(row.data("sourceFieldWidget").value() || 0);
    const field = findValidationField(sourceType, sourceId);
    row.data("operatorWidget").setDataSource(new kendo.data.DataSource({ data: getOperatorsForField(field) }));
    refreshValidationCriterionValueState(row);
}

function refreshValidationCriterionValueState(row) {
    const operator = row.data("operatorWidget").value();
    const valueWrapper = row.data("valueWrapper");
    valueWrapper.toggleClass("is-hidden", operator === "is_true" || operator === "is_false");
}

function getValidationFieldOptions(type) {
    const items = type === "result" ? getResultFields() : getConditions();
    return items.map((item) => ({ value: item.id, label: item.name + " (" + item.code + ")" }));
}

function findValidationField(type, id) {
    const items = type === "result" ? getResultFields() : getConditions();
    return items.find((item) => Number(item.id) === Number(id)) || null;
}

async function saveValidationRuleEditor() {
    if (state.page === "validation-rule-form") {
        requireCrudFormEditing("validationRule");
    }

    const parameter = requireCurrentParameter(2);
    if (!parameter) {
        return;
    }

    const name = trimText($("#validationRuleNameInput").data("kendoTextBox").value());
    if (!name) {
        throw new Error("Informe o nome da validacao.");
    }

    const targetType = $("#validationRuleTargetTypeInput").data("kendoDropDownList").value() || "condition";
    const targetFieldId = Number($("#validationRuleTargetFieldInput").data("kendoDropDownList").value() || 0);
    if (!targetFieldId) {
        throw new Error("Selecione o campo alvo da validacao.");
    }

    const criteria = collectValidationCriteria();
    if (!criteria.length) {
        throw new Error("Cadastre ao menos um criterio para a validacao.");
    }

    const allowedValues = parseOptions($("#validationRuleAllowedValuesInput").data("kendoTextBox").value());
    if (!allowedValues.length) {
        throw new Error("Informe ao menos um valor permitido.");
    }

    const payload = {
        parameter: buildResourceIri(runtimeConfig.apiBaseUrl, "parameters", parameter.id),
        code: normalizeCode($("#validationRuleCodeInput").data("kendoTextBox").value() || name),
        name,
        active: $("#validationRuleActiveInput").data("kendoSwitch").check(),
        message: trimNullableText($("#validationRuleMessageInput").data("kendoTextBox").value()),
        description: trimNullableText($("#validationRuleDescriptionInput").data("kendoTextArea").value()),
        criteria,
        targetType,
        targetCondition: targetType === "condition" ? buildResourceIri(runtimeConfig.apiBaseUrl, "conditions", targetFieldId) : null,
        targetResultField: targetType === "result" ? buildResourceIri(runtimeConfig.apiBaseUrl, "result_fields", targetFieldId) : null,
        allowedValues,
    };

    if (state.validationRuleEditorContext.editingId) {
        await state.api.updateValidationRule(state.validationRuleEditorContext.editingId, payload);
        await refreshAndRender("Validacao atualizada.");
    } else {
        await state.api.createValidationRule(payload);
        await refreshAndRender("Validacao criada.");
    }

    if (state.page === "validation-rule-form") {
        navigateToValidationRuleList();
        return;
    }

    state.windows.validationRuleEditor.close();
}

function collectValidationCriteria() {
    const criteria = [];
    $("#validationRuleCriteriaContainer .clause-row").each((_, element) => {
        const row = $(element);
        const sourceType = row.data("sourceTypeWidget").value() || "condition";
        const sourceId = Number(row.data("sourceFieldWidget").value() || 0);
        const operator = row.data("operatorWidget").value() || "equals";
        const value = row.data("valueWidget").value();
        if (!sourceId) {
            throw new Error("Selecione o campo de todos os criterios.");
        }
        if (operator !== "is_true" && operator !== "is_false" && trimText(value) === "") {
            throw new Error("Informe o valor de todos os criterios.");
        }
        criteria.push({ sourceType, sourceId, operator, value });
    });

    return criteria;
}

async function deleteValidationRule(validationRule) {
    if (!validationRule) {
        return false;
    }

    if (!window.confirm('Excluir a validacao "' + validationRule.name + '"?')) {
        return false;
    }

    await state.api.deleteValidationRule(validationRule.id);
    await refreshAndRender("Validacao removida.");
    return true;
}

function openRuleEditor(rule) {
    if (rule === null) {
        return;
    }

    const parameter = requireCurrentParameter(3);
    if (!parameter) {
        return;
    }

    const sourceRule = rule || null;
    state.ruleEditorContext.editingId = null;
    const outcomes = getOutcomes();

    if (!outcomes.length) {
        notify("Cadastre ao menos uma combinacao para conseguir salvar a regra.", "warning");
    }

    $("#ruleNameInput").data("kendoTextBox").value(sourceRule ? sourceRule.name : "");
    $("#rulePriorityInput").data("kendoNumericTextBox").value(sourceRule ? normalizeManualPriority(sourceRule.priority) : null);
    const outcomeWidget = $("#ruleOutcomeInput").data("kendoDropDownList");
    outcomeWidget.setDataSource(new kendo.data.DataSource({ data: outcomes }));
    outcomeWidget.value(sourceRule ? String(sourceRule.outcomeId || "") : "");
    $("#ruleActiveInput").data("kendoSwitch").check(sourceRule ? Boolean(sourceRule.active) : true);
    $("#ruleValidFromInput").data("kendoDateTimePicker").value(sourceRule ? new Date() : new Date());
    $("#ruleValidUntilInput").data("kendoDateTimePicker").value(null);
    $("#ruleDescriptionInput").data("kendoTextArea").value(sourceRule ? sourceRule.description || "" : "");

    const clausesContainer = $("#ruleClausesContainer");
    clausesContainer.empty();
    if (!outcomes.length) {
        clausesContainer.append('<div class="empty-state" style="min-height:120px;">Este parametro ainda nao possui combinacoes de resultados. Voce pode preparar a regra agora, mas precisara cadastrar uma combinacao antes de salvar.</div>');
    }
    const conditions = getConditions();
    const clauses = sourceRule && Array.isArray(sourceRule.clauses) ? sourceRule.clauses : [];
    if (clauses.length) {
        clauses.forEach((clause) => addClauseRow(clause));
    } else if (conditions.length) {
        addClauseRow({});
    } else {
        clausesContainer.append('<div class="empty-state" style="min-height:120px;">Este parametro nao possui condicoes. Salve a regra sem clausulas para usar uma combinacao direta de resultados.</div>');
    }
    updateRulePriorityPreview();

    state.windows.ruleEditor.title(sourceRule ? "Nova versao da regra" : "Nova regra");
    state.windows.ruleEditor.center().open();
}

function initializeCatalogWindow(selector, width, title) {
    if (!$(selector).length) {
        return;
    }

    $(selector).kendoWindow({
        modal: false,
        visible: false,
        width,
        title,
        actions: ["Close"],
        activate: () => {
            if (window.kendo && typeof window.kendo.resize === "function") {
                window.kendo.resize($(selector), true);
            }
        },
    });
}

function openCatalogWindow(windowKey) {
    const windowInstance = state.windows[windowKey];
    if (!windowInstance) {
        return;
    }

    windowInstance.center().open();
}

function openRuleVersionEditor(rule) {
    if (!rule) {
        return;
    }

    notify('Regras nao podem ser alteradas. Crie uma nova versao com outra vigencia para preservar o historico.', "info");
    openRuleEditor(rule);
}

function openRuleExpirationEditor(rule) {
    if (!rule) {
        return;
    }

    if (rule.validUntil) {
        throw new Error('Esta regra ja possui vigencia final definida em "' + formatDateTime(rule.validUntil) + '".');
    }

    openGenericEditor({
        title: "Encerrar vigencia da regra",
        initialValue: {
            validUntil: getRuleExpirationDefaultDate(rule),
            note: "A regra deixara de ser considerada a partir da data e hora final informadas.",
        },
        fields: [
            { name: "validUntil", label: "Vigencia final", type: "datetime", required: true, helpText: "Informe quando esta regra deve deixar de valer sem criar substituta." },
        ],
        onSubmit: async (values) => {
            if (!(values.validUntil instanceof Date) || Number.isNaN(values.validUntil.getTime())) {
                throw new Error("Informe a data e hora de vigencia final da regra.");
            }

            await state.api.expireRule(rule.id, { validUntil: values.validUntil.toISOString() });
            await refreshAndRender("Vigencia da regra encerrada.");
        },
    });
}

function addClauseRow(clause = {}) {
    const container = $("#ruleClausesContainer");
    const row = $('<div class="clause-row"></div>');

    const conditionField = $('<label class="field-block"><span>Condicao</span><input></label>');
    const operatorField = $('<label class="field-block"><span>Operador</span><input></label>');
    const valueField = $('<label class="field-block"><span>Valor esperado</span><div class="clause-value-slot"></div></label>');
    const removeHost = $('<div class="field-block"></div>');
    const removeButton = $('<button type="button">Remover</button>');
    removeHost.append('<span>&nbsp;</span>', removeButton);

    row.append(conditionField, operatorField, valueField, removeHost);
    container.append(row);

    const conditionWidget = conditionField.find("input").kendoDropDownList({
        optionLabel: "Selecione a condicao",
        dataTextField: "name",
        dataValueField: "id",
        dataSource: getConditions(),
        change: () => {
            refreshClauseValueField(row);
            updateRulePriorityPreview();
        },
    }).data("kendoDropDownList");

    const operatorWidget = operatorField.find("input").kendoDropDownList({
        dataTextField: "label",
        dataValueField: "value",
        dataSource: OPERATORS,
        change: () => refreshClauseValueField(row),
    }).data("kendoDropDownList");

    removeButton.kendoButton({
        icon: "trash",
        click: () => {
            row.remove();
            updateRulePriorityPreview();
        },
    });

    row.data("conditionWidget", conditionWidget);
    row.data("operatorWidget", operatorWidget);
    row.data("valueRef", null);

    conditionWidget.value(clause.conditionId != null ? String(clause.conditionId) : "");
    operatorWidget.value(clause.operator || "equals");
    refreshClauseValueField(row, clause.comparisonValue);
    updateRulePriorityPreview();
    if (state.page === "rule-form") {
        updateRuleFormState();
    }
}

function refreshClauseValueField(row, currentValue) {
    const conditionWidget = row.data("conditionWidget");
    const operatorWidget = row.data("operatorWidget");
    const slot = row.find(".clause-value-slot");
    const condition = getConditions().find((item) => Number(item.id) === Number(conditionWidget ? conditionWidget.value() : 0));
    if (operatorWidget) {
        const availableOperators = getOperatorsForField(condition);
        operatorWidget.setDataSource(new kendo.data.DataSource({ data: availableOperators }));
        const currentOperator = operatorWidget.value();
        operatorWidget.value(availableOperators.some((item) => item.value === currentOperator) ? currentOperator : (availableOperators[0] ? availableOperators[0].value : "equals"));
    }
    const operator = operatorWidget ? operatorWidget.value() : "equals";

    slot.empty();
    row.data("valueRef", null);

    if (!condition) {
        slot.text("Selecione uma condicao.");
        return;
    }

    if (operator === "is_true" || operator === "is_false") {
        slot.text("Este operador nao precisa de valor.");
        return;
    }

    const fieldRef = mountTypedInput(slot, condition, currentValue == null ? null : currentValue);
    row.data("valueRef", fieldRef);
}

function collectRuleEditorClausesPreview() {
    const clauses = [];

    $("#ruleClausesContainer .clause-row").each(function collectClausePreview() {
        const row = $(this);
        const conditionWidget = row.data("conditionWidget");
        const conditionId = Number(conditionWidget ? conditionWidget.value() : 0);
        if (!conditionId) {
            return;
        }

        clauses.push({ conditionId });
    });

    return clauses;
}

function buildRulePrioritySnapshot(clauses, informedPriority, conditions) {
    const conditionItems = Array.isArray(conditions) ? conditions : getConditions();
    const conditionsById = new Map(conditionItems.map((item) => [Number(item.id), item]));
    const processedConditionIds = new Set();
    let calculated = 0;

    (Array.isArray(clauses) ? clauses : []).forEach((clause) => {
        const conditionId = Number(clause && clause.conditionId ? clause.conditionId : 0);
        if (!conditionId || processedConditionIds.has(conditionId)) {
            return;
        }

        processedConditionIds.add(conditionId);
        const condition = conditionsById.get(conditionId);
        calculated += readInteger(condition && condition.weight, 0);
    });

    const informed = normalizeManualPriority(informedPriority);
    return {
        informed,
        calculated,
        specificConditionCount: processedConditionIds.size,
        considered: informed == null ? calculated : informed,
    };
}

function updateRulePriorityPreview() {
    const manualPriority = $("#rulePriorityInput").data("kendoNumericTextBox");
    const snapshot = buildRulePrioritySnapshot(
        collectRuleEditorClausesPreview(),
        manualPriority ? manualPriority.value() : null
    );

    $("#ruleCalculatedPriorityValue").text(String(snapshot.calculated));
    $("#ruleConsideredPriorityValue").text(String(snapshot.considered));
}

async function saveRuleEditor() {
    if (state.page === "rule-form") {
        requireCrudFormEditing("rule");
    }

    const parameter = requireCurrentParameter(3);
    if (!parameter) {
        return;
    }

    const name = trimText($("#ruleNameInput").data("kendoTextBox").value());
    if (!name) {
        throw new Error("Informe o nome da regra.");
    }

    const outcomeId = Number($("#ruleOutcomeInput").data("kendoDropDownList").value() || 0);
    if (!outcomeId) {
        throw new Error("Selecione a combinacao de resultados da regra.");
    }

    const validFromDate = $("#ruleValidFromInput").data("kendoDateTimePicker").value();
    if (!validFromDate) {
        throw new Error("Informe a data e hora de vigencia inicial da regra.");
    }

    const validUntilDate = $("#ruleValidUntilInput").data("kendoDateTimePicker").value();
    if (validUntilDate && validUntilDate < validFromDate) {
        throw new Error("A data e hora de vigencia final nao pode ser menor que a vigencia inicial.");
    }

    const clauses = [];
    const conditions = getConditions();
    $("#ruleClausesContainer .clause-row").each(function collectClause() {
        const row = $(this);
        const conditionWidget = row.data("conditionWidget");
        const operatorWidget = row.data("operatorWidget");
        const valueRef = row.data("valueRef");
        const conditionId = Number(conditionWidget ? conditionWidget.value() : 0);
        const operator = operatorWidget ? operatorWidget.value() : "equals";
        const condition = getConditions().find((item) => Number(item.id) === conditionId);

        if (!conditionId || !condition) {
            throw new Error("Selecione a condicao de cada clausula.");
        }

        let comparisonValue = null;
        if (operator !== "is_true" && operator !== "is_false") {
            comparisonValue = readTypedFieldValue(valueRef);
            if (isEmptyEvaluationValue(comparisonValue, condition.fieldType)) {
                throw new Error('Informe o valor esperado para a condicao "' + condition.name + '".');
            }
        }

        clauses.push({
            conditionId,
            operator,
            comparisonValue: comparisonValue == null ? null : serializeTypedValue(condition.fieldType, comparisonValue),
        });
    });

    if (!clauses.length && conditions.length) {
        throw new Error("Adicione ao menos uma clausula a regra.");
    }

    const prioritySnapshot = buildRulePrioritySnapshot(clauses, $("#rulePriorityInput").data("kendoNumericTextBox").value());

    const payload = {
        parameter: buildResourceIri(runtimeConfig.apiBaseUrl, "parameters", parameter.id),
        name,
        description: trimNullableText($("#ruleDescriptionInput").data("kendoTextArea").value()),
        priority: prioritySnapshot.informed,
        active: $("#ruleActiveInput").data("kendoSwitch").check(),
        validFrom: validFromDate.toISOString(),
        validUntil: validUntilDate ? validUntilDate.toISOString() : null,
        outcome: buildResourceIri(runtimeConfig.apiBaseUrl, "outcomes", outcomeId),
        clauses,
    };

    await state.api.createRule(payload);
    await refreshAndRender("Regra criada.");

    if (state.page === "rule-form") {
        navigateToRuleList();
        return;
    }

    state.windows.ruleEditor.close();
}

async function deleteRule(rule) {
    if (!rule) {
        return false;
    }

    const evaluationInUse = state.resources.evaluations.find((item) => Number(item.matchedRuleId) === Number(rule.id));
    if (evaluationInUse) {
        throw new Error('Nao e possivel excluir uma regra associada ao historico de avaliacoes. Avaliacao em: "' + formatDateTime(evaluationInUse.matchedAt) + '".');
    }

    if (!window.confirm('Excluir a regra "' + rule.name + '"?')) {
        return false;
    }

    await state.api.deleteRule(rule.id);
    await refreshAndRender("Regra removida.");
    return true;
}

function renderEvaluationForm() {
    const container = $("#evaluationForm");
    container.empty();
    state.evaluationWidgets.clear();

    const parameter = getCurrentParameter();
    if (!parameter) {
        container.append('<div class="empty-state" style="grid-column:1/-1; min-height:180px;">Cadastre um parametro para liberar o formulario de avaliacao.</div>');
        return;
    }

    const conditions = getConditions();
    if (!conditions.length) {
        container.append('<div class="empty-state" style="grid-column:1/-1; min-height:180px;">Este parametro nao possui condicoes. Use o botao de avaliar para aplicar a regra padrao ativa e obter os valores diretos.</div>');
        return;
    }

    conditions.sort(sortByName).forEach((condition) => {
        const field = $('<label class="field-block"></label>');
        field.append($('<span></span>').text(condition.name + (condition.required ? " *" : "")));
        const slot = $('<div></div>');
        field.append(slot);

        if (condition.description) {
            field.append($('<small class="field-help"></small>').text(condition.description));
        } else if (condition.fieldType === "parameter" && condition.referencedParameterId) {
            field.append($('<small class="field-help"></small>').text('Selecione uma regra do parametro "' + (resolveParameterName(condition.referencedParameterId) || "referenciado") + '".'));
        } else if (condition.sourceType === "data_source") {
            field.append($('<small class="field-help"></small>').text("Cadastro aponta uma fonte externa, mas esta tela ainda nao executa a consulta automaticamente."));
        }

        container.append(field);
        state.evaluationWidgets.set(Number(condition.id), { condition, fieldRef: mountTypedInput(slot, condition, null, { optionLabel: condition.required ? null : "Selecione" }) });
    });
}

function clearEvaluationForm() {
    state.evaluationWidgets.forEach((entry) => setTypedFieldValue(entry.fieldRef, null));
    clearEvaluationResult();
}

async function runEvaluation() {
    const parameter = requireCurrentParameter(3);
    if (!parameter) {
        return;
    }

    const conditions = getConditions();
    if (!state.evaluationWidgets.size && conditions.length) {
        throw new Error("Cadastre condicoes antes de executar a avaliacao.");
    }

    const values = [];
    state.evaluationWidgets.forEach((entry) => {
        const value = readTypedFieldValue(entry.fieldRef);
        if (isEmptyEvaluationValue(value, entry.condition.fieldType)) {
            if (entry.condition.required) {
                throw new Error('A condicao obrigatoria "' + entry.condition.name + '" nao foi informada.');
            }
            return;
        }

        values.push({ conditionId: Number(entry.condition.id), value: serializeTypedValue(entry.condition.fieldType, value) });
    });

    if (!values.length && conditions.length) {
        throw new Error("Informe ao menos uma condicao para avaliar.");
    }

    const evaluation = await state.api.resolveEvaluation({ parameterId: Number(parameter.id), values });
    renderEvaluationResult(evaluation);
    await refreshEvaluationHistory();
    notify("Avaliacao concluida.", "success");
}

function renderEvaluationResult(evaluation) {
    if (!evaluation) {
        clearEvaluationResult();
        return;
    }

    state.lastEvaluation = evaluation;
    $("#evaluationEmptyState").addClass("is-hidden");
    $("#evaluationResultCard").removeClass("is-hidden");
    $("#resultStatusPill")
        .removeClass("ok warn danger")
        .addClass(evaluation.matched ? "ok" : "danger")
        .text(evaluation.matched ? "Regra encontrada" : "Sem regra");
    $("#resultOutcomeName").text(evaluation.matchedOutcomeName || "Nenhuma combinacao");
    $("#resultOutcomeCode").text(evaluation.matchedOutcomeCode || "-");
    $("#resultRuleName").text(evaluation.matchedRuleName || "-");
    $("#resultMatchedAt").text(formatDateTime(evaluation.matchedAt));
    $("#resultMessage").text(evaluation.message || "-");
    $("#showRuleLookupAuditButton").closest(".form-actions").toggleClass("is-hidden", !evaluation.matched || !evaluation.matchedRuleId);

    const outputValues = Array.isArray(evaluation.outputValues) ? evaluation.outputValues : [];
    const outputList = $("#resultOutputValuesList");
    outputList.empty();
    if (!outputValues.length) {
        $("#resultOutputValuesEmpty").removeClass("is-hidden");
        return;
    }

    $("#resultOutputValuesEmpty").addClass("is-hidden");
    outputValues.forEach((item) => {
        const card = $('<div class="result-output-item"></div>');
        card.append($('<strong></strong>').text(item.resultFieldName || item.resultFieldCode || "Campo"));
        card.append($('<span></span>').text(formatTypedOutputValue(item.value)));
        outputList.append(card);
    });
}

function clearEvaluationResult() {
    state.lastEvaluation = null;
    $("#evaluationEmptyState").removeClass("is-hidden");
    $("#evaluationResultCard").addClass("is-hidden");
    $("#resultOutputValuesList").empty();
    $("#resultOutputValuesEmpty").removeClass("is-hidden");
}

async function showRuleLookupAuditForLastEvaluation() {
    const evaluation = state.lastEvaluation;
    if (!evaluation || !evaluation.matchedRuleId || !evaluation.parameterId) {
        notify("Execute uma avaliacao com regra encontrada antes de consultar o log.", "warning");
        return;
    }

    const logs = await state.api.listRuleLookupAuditLogs({
        parameterId: evaluation.parameterId,
        ruleId: evaluation.matchedRuleId,
        limit: 1,
    });

    if (!logs.length) {
        notify("Nenhum log de busca foi encontrado para esta regra.", "warning");
        return;
    }

    const log = logs[0];
    const details = log.details || {};
    const message = [
        "Origem: " + (log.lookupSource || "-"),
        "Data: " + formatDateTime(log.createdAt),
        "Regra: " + (details.matchedRuleName || evaluation.matchedRuleName || "-"),
        "Prioridade considerada: " + (details.consideredPriority != null ? details.consideredPriority : "-"),
        "Prioridade calculada: " + (details.calculatedPriority != null ? details.calculatedPriority : "-"),
        "Condicoes especificas: " + (details.specificConditionCount != null ? details.specificConditionCount : "-"),
        "Ordem: " + (details.selectionOrder || "-"),
        "Mensagem: " + (details.message || "-"),
        "",
        "Filtro:",
        log.filterText || "-",
    ].join("\n");

    window.alert(message);
}

function openDatabaseRepositoryEditor(repository) {
    if (repository === null) {
        return;
    }

    openGenericEditor({
        title: repository ? "Editar repositorio BD" : "Novo repositorio BD",
        initialValue: repository || { code: "", name: "", description: "", driver: "pdo_mysql", host: "localhost", port: null, databaseName: "", schemaName: "", username: "", password: "" },
        fields: [
            { name: "code", label: "Codigo", type: "text", required: true },
            { name: "name", label: "Nome", type: "text", required: true },
            { name: "driver", label: "Driver", type: "select", options: DB_DRIVERS, required: true },
            { name: "host", label: "Host", type: "text", required: true },
            { name: "port", label: "Porta", type: "number", decimals: 0, min: 0 },
            { name: "databaseName", label: "Banco", type: "text", required: true },
            { name: "schemaName", label: "Schema", type: "text" },
            { name: "username", label: "Usuario", type: "text" },
            { name: "password", label: "Senha", type: "password" },
            { name: "description", label: "Descricao", type: "textarea", width: "full", rows: 3 },
        ],
        onSubmit: async (values) => {
            const payload = {
                code: normalizeCode(values.code || values.name),
                name: trimText(values.name),
                description: trimNullableText(values.description),
                driver: values.driver || "pdo_mysql",
                host: trimText(values.host),
                port: values.port == null || values.port === "" ? null : Number(values.port),
                databaseName: trimText(values.databaseName),
                schemaName: trimNullableText(values.schemaName),
                username: trimNullableText(values.username),
                password: trimNullableText(values.password),
            };

            if (repository) {
                await state.api.updateDatabaseRepository(repository.id, payload);
                await refreshAndRender("Repositorio BD atualizado.");
            } else {
                await state.api.createDatabaseRepository(payload);
                await refreshAndRender("Repositorio BD criado.");
            }
        },
    });
}

function databaseRepositoryFields() {
    return [
        { name: "code", label: "Codigo", type: "text", required: true },
        { name: "name", label: "Nome", type: "text", required: true },
        { name: "driver", label: "Driver", type: "select", options: DB_DRIVERS, required: true },
        { name: "host", label: "Host", type: "text", required: true },
        { name: "port", label: "Porta", type: "number", decimals: 0, min: 0 },
        { name: "databaseName", label: "Banco", type: "text", required: true },
        { name: "schemaName", label: "Schema", type: "text" },
        { name: "username", label: "Usuario", type: "text" },
        { name: "password", label: "Senha", type: "password" },
        { name: "description", label: "Descricao", type: "textarea", width: "full", rows: 3 },
    ];
}

async function saveDatabaseRepositoryFromValues(repository, values) {
    const payload = {
        code: normalizeCode(values.code || values.name),
        name: trimText(values.name),
        description: trimNullableText(values.description),
        driver: values.driver || "pdo_mysql",
        host: trimText(values.host),
        port: values.port == null || values.port === "" ? null : Number(values.port),
        databaseName: trimText(values.databaseName),
        schemaName: trimNullableText(values.schemaName),
        username: trimNullableText(values.username),
        password: trimNullableText(values.password),
    };

    if (repository) {
        await state.api.updateDatabaseRepository(repository.id, payload);
    } else {
        await state.api.createDatabaseRepository(payload);
    }
}

function openApiRepositoryEditor(repository) {
    if (repository === null) {
        return;
    }

    openGenericEditor({
        title: repository ? "Editar repositorio API" : "Novo repositorio API",
        initialValue: repository || { code: "", name: "", description: "", baseUrl: "", authType: "none", username: "", password: "", token: "", headersText: "" },
        fields: [
            { name: "code", label: "Codigo", type: "text", required: true },
            { name: "name", label: "Nome", type: "text", required: true },
            { name: "baseUrl", label: "Base URL", type: "text", required: true, width: "full" },
            { name: "authType", label: "Autenticacao", type: "select", options: API_AUTH_TYPES, required: true },
            { name: "username", label: "Usuario", type: "text", visibleWhen: (values) => values.authType === "basic" },
            { name: "password", label: "Senha", type: "password", visibleWhen: (values) => values.authType === "basic" },
            { name: "token", label: "Token", type: "textarea", rows: 3, width: "full", visibleWhen: (values) => values.authType === "bearer" },
            { name: "headersText", label: "Cabecalhos adicionais", type: "textarea", rows: 4, width: "full", helpText: "Um cabecalho por linha. Exemplo: X-Api-Key: 123" },
            { name: "description", label: "Descricao", type: "textarea", width: "full", rows: 3 },
        ],
        onSubmit: async (values) => {
            const payload = {
                code: normalizeCode(values.code || values.name),
                name: trimText(values.name),
                description: trimNullableText(values.description),
                baseUrl: trimText(values.baseUrl),
                authType: values.authType || "none",
                username: trimNullableText(values.username),
                password: trimNullableText(values.password),
                token: trimNullableText(values.token),
                headers: splitLines(values.headersText),
            };

            if (repository) {
                await state.api.updateApiRepository(repository.id, payload);
                await refreshAndRender("Repositorio API atualizado.");
            } else {
                await state.api.createApiRepository(payload);
                await refreshAndRender("Repositorio API criado.");
            }
        },
    });
}

function apiRepositoryFields() {
    return [
        { name: "code", label: "Codigo", type: "text", required: true },
        { name: "name", label: "Nome", type: "text", required: true },
        { name: "baseUrl", label: "Base URL", type: "text", required: true, width: "full" },
        { name: "authType", label: "Autenticacao", type: "select", options: API_AUTH_TYPES, required: true },
        { name: "username", label: "Usuario", type: "text", visibleWhen: (values) => values.authType === "basic" },
        { name: "password", label: "Senha", type: "password", visibleWhen: (values) => values.authType === "basic" },
        { name: "token", label: "Token", type: "textarea", rows: 3, width: "full", visibleWhen: (values) => values.authType === "bearer" },
        { name: "headersText", label: "Cabecalhos adicionais", type: "textarea", rows: 4, width: "full", helpText: "Um cabecalho por linha. Exemplo: X-Api-Key: 123" },
        { name: "description", label: "Descricao", type: "textarea", width: "full", rows: 3 },
    ];
}

async function saveApiRepositoryFromValues(repository, values) {
    const payload = {
        code: normalizeCode(values.code || values.name),
        name: trimText(values.name),
        description: trimNullableText(values.description),
        baseUrl: trimText(values.baseUrl),
        authType: values.authType || "none",
        username: trimNullableText(values.username),
        password: trimNullableText(values.password),
        token: trimNullableText(values.token),
        headers: splitLines(values.headersText),
    };

    if (repository) {
        await state.api.updateApiRepository(repository.id, payload);
    } else {
        await state.api.createApiRepository(payload);
    }
}

function openDataSourceEditor(dataSource) {
    if (dataSource === null) {
        return;
    }

    openGenericEditor({
        title: dataSource ? "Editar fonte de dados" : "Nova fonte de dados",
        initialValue: dataSource || { code: "", name: "", description: "", repositoryType: "db", databaseRepositoryId: null, apiRepositoryId: null, sqlQuery: "", rootTag: "", labelTag: "", valueTag: "", extraTagsText: "" },
        fields: [
            { name: "code", label: "Codigo", type: "text", required: true },
            { name: "name", label: "Nome", type: "text", required: true },
            { name: "repositoryType", label: "Tipo de repositorio", type: "select", options: REPOSITORY_TYPES, required: true },
            { name: "databaseRepositoryId", label: "Repositorio BD", type: "select", options: () => getDatabaseRepositories().map((item) => ({ value: item.id, label: item.name })), visibleWhen: (values) => values.repositoryType === "db", optionLabel: "Selecione um repositorio" },
            { name: "apiRepositoryId", label: "Repositorio API", type: "select", options: () => getApiRepositories().map((item) => ({ value: item.id, label: item.name })), visibleWhen: (values) => values.repositoryType === "api", optionLabel: "Selecione um repositorio" },
            { name: "sqlQuery", label: "Consulta SQL", type: "textarea", width: "full", rows: 5, visibleWhen: (values) => values.repositoryType === "db" },
            { name: "rootTag", label: "Tag raiz", type: "text", visibleWhen: (values) => values.repositoryType === "api" },
            { name: "labelTag", label: "Tag de rotulo", type: "text", visibleWhen: (values) => values.repositoryType === "api" },
            { name: "valueTag", label: "Tag de valor", type: "text", visibleWhen: (values) => values.repositoryType === "api" },
            { name: "extraTagsText", label: "Tags extras", type: "textarea", rows: 4, width: "full", visibleWhen: (values) => values.repositoryType === "api", helpText: "Uma tag adicional por linha." },
            { name: "description", label: "Descricao", type: "textarea", width: "full", rows: 3 },
        ],
        onSubmit: async (values) => {
            if (values.repositoryType === "db" && !values.databaseRepositoryId) {
                throw new Error("Selecione o repositorio BD da fonte de dados.");
            }
            if (values.repositoryType === "api" && !values.apiRepositoryId) {
                throw new Error("Selecione o repositorio API da fonte de dados.");
            }

            const payload = {
                code: normalizeCode(values.code || values.name),
                name: trimText(values.name),
                description: trimNullableText(values.description),
                databaseRepository: values.repositoryType === "db" && values.databaseRepositoryId ? buildResourceIri(runtimeConfig.apiBaseUrl, "database_repositories", values.databaseRepositoryId) : null,
                apiRepository: values.repositoryType === "api" && values.apiRepositoryId ? buildResourceIri(runtimeConfig.apiBaseUrl, "api_repositories", values.apiRepositoryId) : null,
                sqlQuery: values.repositoryType === "db" ? trimNullableText(values.sqlQuery) : null,
                rootTag: values.repositoryType === "api" ? trimNullableText(values.rootTag) : null,
                labelTag: values.repositoryType === "api" ? trimNullableText(values.labelTag) : null,
                valueTag: values.repositoryType === "api" ? trimNullableText(values.valueTag) : null,
                extraTags: values.repositoryType === "api" ? splitLines(values.extraTagsText) : [],
            };

            if (dataSource) {
                await state.api.updateDataSource(dataSource.id, payload);
                await refreshAndRender("Fonte de dados atualizada.");
            } else {
                await state.api.createDataSource(payload);
                await refreshAndRender("Fonte de dados criada.");
            }
        },
    });
}

function dataSourceFields() {
    return [
        { name: "code", label: "Codigo", type: "text", required: true },
        { name: "name", label: "Nome", type: "text", required: true },
        { name: "repositoryType", label: "Tipo de repositorio", type: "select", options: REPOSITORY_TYPES, required: true },
        { name: "databaseRepositoryId", label: "Repositorio BD", type: "select", options: () => getDatabaseRepositories().map((item) => ({ value: item.id, label: item.name })), visibleWhen: (values) => values.repositoryType === "db", optionLabel: "Selecione um repositorio" },
        { name: "apiRepositoryId", label: "Repositorio API", type: "select", options: () => getApiRepositories().map((item) => ({ value: item.id, label: item.name })), visibleWhen: (values) => values.repositoryType === "api", optionLabel: "Selecione um repositorio" },
        { name: "sqlQuery", label: "Consulta SQL", type: "textarea", width: "full", rows: 5, visibleWhen: (values) => values.repositoryType === "db" },
        { name: "rootTag", label: "Tag raiz", type: "text", visibleWhen: (values) => values.repositoryType === "api" },
        { name: "labelTag", label: "Tag de rotulo", type: "text", visibleWhen: (values) => values.repositoryType === "api" },
        { name: "valueTag", label: "Tag de valor", type: "text", visibleWhen: (values) => values.repositoryType === "api" },
        { name: "extraTagsText", label: "Tags extras", type: "textarea", rows: 4, width: "full", visibleWhen: (values) => values.repositoryType === "api", helpText: "Uma tag adicional por linha." },
        { name: "description", label: "Descricao", type: "textarea", width: "full", rows: 3 },
    ];
}

async function saveDataSourceFromValues(dataSource, values) {
    if (values.repositoryType === "db" && !values.databaseRepositoryId) {
        throw new Error("Selecione o repositorio BD da fonte de dados.");
    }
    if (values.repositoryType === "api" && !values.apiRepositoryId) {
        throw new Error("Selecione o repositorio API da fonte de dados.");
    }

    const payload = {
        code: normalizeCode(values.code || values.name),
        name: trimText(values.name),
        description: trimNullableText(values.description),
        databaseRepository: values.repositoryType === "db" && values.databaseRepositoryId ? buildResourceIri(runtimeConfig.apiBaseUrl, "database_repositories", values.databaseRepositoryId) : null,
        apiRepository: values.repositoryType === "api" && values.apiRepositoryId ? buildResourceIri(runtimeConfig.apiBaseUrl, "api_repositories", values.apiRepositoryId) : null,
        sqlQuery: values.repositoryType === "db" ? trimNullableText(values.sqlQuery) : null,
        rootTag: values.repositoryType === "api" ? trimNullableText(values.rootTag) : null,
        labelTag: values.repositoryType === "api" ? trimNullableText(values.labelTag) : null,
        valueTag: values.repositoryType === "api" ? trimNullableText(values.valueTag) : null,
        extraTags: values.repositoryType === "api" ? splitLines(values.extraTagsText) : [],
    };

    if (dataSource) {
        await state.api.updateDataSource(dataSource.id, payload);
    } else {
        await state.api.createDataSource(payload);
    }
}

async function deleteDatabaseRepository(repository) {
    if (!repository) {
        return false;
    }

    const dataSourceInUse = state.resources.dataSources.find((item) => Number(item.databaseRepositoryId) === Number(repository.id));
    if (dataSourceInUse) {
        throw new Error('Nao e possivel excluir um repositorio BD associado a fontes de dados. Fonte em uso: "' + dataSourceInUse.name + '".');
    }

    if (!window.confirm('Excluir o repositorio BD "' + repository.name + '"?')) {
        return false;
    }

    await state.api.deleteDatabaseRepository(repository.id);
    await refreshAndRender("Repositorio BD removido.");
    return true;
}

async function deleteApiRepository(repository) {
    if (!repository) {
        return false;
    }

    const dataSourceInUse = state.resources.dataSources.find((item) => Number(item.apiRepositoryId) === Number(repository.id));
    if (dataSourceInUse) {
        throw new Error('Nao e possivel excluir um repositorio API associado a fontes de dados. Fonte em uso: "' + dataSourceInUse.name + '".');
    }

    if (!window.confirm('Excluir o repositorio API "' + repository.name + '"?')) {
        return false;
    }

    await state.api.deleteApiRepository(repository.id);
    await refreshAndRender("Repositorio API removido.");
    return true;
}

async function deleteDataSource(dataSource) {
    if (!dataSource) {
        return false;
    }

    const conditionInUse = state.resources.conditions.find((item) => Number(item.dataSourceId) === Number(dataSource.id));
    if (conditionInUse) {
        throw new Error('Nao e possivel excluir uma fonte de dados associada a condicoes. Condicao em uso: "' + conditionInUse.name + '".');
    }

    const resultFieldInUse = state.resources.resultFields.find((item) => Number(item.dataSourceId) === Number(dataSource.id));
    if (resultFieldInUse) {
        throw new Error('Nao e possivel excluir uma fonte de dados associada a campos de resultado. Campo em uso: "' + resultFieldInUse.name + '".');
    }

    if (!window.confirm('Excluir a fonte de dados "' + dataSource.name + '"?')) {
        return false;
    }

    await state.api.deleteDataSource(dataSource.id);
    await refreshAndRender("Fonte de dados removida.");
    return true;
}

function openGenericEditor(config) {
    state.genericEditorContext = {
        fields: config.fields,
        onSubmit: config.onSubmit,
        widgets: {},
    };

    state.windows.genericEditor.title(config.title);
    buildGenericEditorFields(config.fields, config.initialValue || {});
    refreshGenericEditorVisibility();
    state.windows.genericEditor.center().open();
}

function buildGenericEditorFields(fields, initialValue, options = {}) {
    const context = options.context || state.genericEditorContext;
    const host = $(options.hostSelector || "#genericEditorFields");
    const inputPrefix = options.inputPrefix || "generic-editor-";
    const refreshVisibility = options.refreshVisibility || (() => refreshGenericEditorVisibility(context));
    host.empty();
    context.widgets = {};

    fields.forEach((field) => {
        const wrapper = $('<label class="editor-field"></label>').attr("data-field-name", field.name);
        if (field.width === "full") {
            wrapper.addClass("full");
        }

        wrapper.append($('<span></span>').text(field.label + (field.required ? " *" : "")));

        const inputId = inputPrefix + field.name;
        if (field.type === "textarea") {
            wrapper.append($('<textarea></textarea>').attr("id", inputId));
        } else {
            wrapper.append($('<input>').attr("id", inputId));
        }

        if (field.helpText) {
            wrapper.append($('<small class="field-help"></small>').text(field.helpText));
        }

        host.append(wrapper);

        const input = $("#" + inputId);
        const options = typeof field.options === "function" ? field.options() : field.options;
        let widget = null;

        switch (field.type) {
            case "textarea":
                input.kendoTextArea({ rows: field.rows || 3, placeholder: field.placeholder || "" });
                widget = input.data("kendoTextArea");
                widget.value(initialValue[field.name] || field.defaultValue || "");
                break;
            case "date":
                input.kendoDatePicker({
                    format: field.format || "dd/MM/yyyy",
                    value: initialValue[field.name] != null ? kendo.parseDate(initialValue[field.name]) : (field.defaultValue != null ? field.defaultValue : null),
                });
                widget = input.data("kendoDatePicker");
                break;
            case "datetime":
                input.kendoDateTimePicker({
                    format: field.format || "dd/MM/yyyy HH:mm",
                    value: initialValue[field.name] != null ? kendo.parseDate(initialValue[field.name]) : (field.defaultValue != null ? field.defaultValue : null),
                });
                widget = input.data("kendoDateTimePicker");
                break;
            case "number":
                input.kendoNumericTextBox({
                    format: field.format || (field.decimals ? "n" + field.decimals : "n0"),
                    decimals: field.decimals || 0,
                    min: field.min,
                    step: field.step || 1,
                    spinners: false,
                    value: initialValue[field.name] != null ? Number(initialValue[field.name]) : (field.defaultValue != null ? Number(field.defaultValue) : null),
                });
                widget = input.data("kendoNumericTextBox");
                break;
            case "select":
                input.kendoDropDownList({
                    optionLabel: field.optionLabel === undefined ? "Selecione" : field.optionLabel,
                    dataTextField: "label",
                    dataValueField: "value",
                    dataSource: options || [],
                    change: refreshVisibility,
                });
                widget = input.data("kendoDropDownList");
                widget.value(initialValue[field.name] != null ? String(initialValue[field.name]) : (field.defaultValue != null ? String(field.defaultValue) : ""));
                break;
            case "checkbox":
                input.kendoSwitch({ checked: Boolean(initialValue[field.name] != null ? initialValue[field.name] : field.defaultValue), change: refreshVisibility });
                widget = input.data("kendoSwitch");
                break;
            default:
                input.kendoTextBox({ placeholder: field.placeholder || "" });
                widget = input.data("kendoTextBox");
                widget.value(initialValue[field.name] != null ? initialValue[field.name] : (field.defaultValue || ""));
                if (field.type === "password" && widget.input) {
                    widget.input.attr("type", "password");
                }
                break;
        }

        context.widgets[field.name] = { field, widget, wrapper };
    });
}

function collectGenericEditorValues(context = state.genericEditorContext) {
    const result = {};
    Object.keys(context.widgets).forEach((name) => {
        const entry = context.widgets[name];
        const widget = entry.widget;

        if (!widget) {
            result[name] = null;
            return;
        }

        if (typeof widget.check === "function") {
            result[name] = widget.check();
            return;
        }

        result[name] = widget.value();
    });
    return result;
}

function refreshGenericEditorVisibility(context = state.genericEditorContext) {
    if (!context) {
        return;
    }

    let values = collectGenericEditorValues(context);
    Object.values(context.widgets).forEach((entry) => {
        if (typeof entry.field.syncState === "function") {
            entry.field.syncState(values, entry, context.widgets);
        }
    });
    values = collectGenericEditorValues(context);
    Object.values(context.widgets).forEach((entry) => {
        if (typeof entry.field.visibleWhen !== "function") {
            entry.wrapper.removeClass("is-hidden");
            return;
        }

        entry.wrapper.toggleClass("is-hidden", !entry.field.visibleWhen(values));
    });
}

function syncFieldDefinitionSourceType(values, entry) {
    const widget = entry && entry.widget;
    if (!widget || typeof widget.setDataSource !== "function" || typeof widget.value !== "function") {
        return;
    }

    const forceGenericList = values.fieldType === "option";
    const availableOptions = forceGenericList
        ? [{ value: "list", label: "Listas genericas" }]
        : SOURCE_TYPES;
    const optionsKey = availableOptions.map((item) => item.value + ":" + item.label).join("|");
    const currentValue = String(widget.value() || values.sourceType || "");

    if (entry.sourceOptionsKey !== optionsKey) {
        widget.setDataSource(new kendo.data.DataSource({ data: availableOptions }));
        entry.sourceOptionsKey = optionsKey;
    }

    if (forceGenericList) {
        widget.value("list");
        if (typeof widget.enable === "function") {
            widget.enable(false);
        }
        return;
    }

    const nextValue = SOURCE_TYPES.some((item) => item.value === currentValue) && currentValue !== "list"
        ? currentValue
        : "manual";
    widget.value(nextValue);
    if (typeof widget.enable === "function") {
        widget.enable(true);
    }
}

function getRuleExpirationDefaultDate(rule) {
    const now = new Date();
    const validFrom = rule && rule.validFrom ? new Date(rule.validFrom) : null;

    if (validFrom && !Number.isNaN(validFrom.getTime()) && validFrom > now) {
        return validFrom;
    }

    return now;
}

function buildFieldDefinitionDescriptors(entityLabel, options = {}) {
    const descriptors = [
        { name: "code", label: "Codigo", type: "text", required: true },
        { name: "name", label: "Nome", type: "text", required: true },
        { name: "fieldType", label: "Tipo do campo", type: "select", options: options.fieldTypes || FIELD_TYPES, required: true },
        { name: "referencedParameterId", label: "Parametro referenciado", type: "select", options: () => getAllParameters().map((item) => ({ value: item.id, label: buildParameterSelectorLabel(item) + " | " + resolveParameterGroupLabel(item) })), visibleWhen: (values) => values.fieldType === "parameter", optionLabel: "Selecione um parametro" },
        {
            name: "sourceType",
            label: "Origem dos valores",
            type: "select",
            options: SOURCE_TYPES,
            required: true,
            visibleWhen: (values) => values.fieldType !== "parameter",
            syncState: options.forceOptionSourceList
                ? (values, entry) => syncFieldDefinitionSourceType(values, entry)
                : null,
        },
        { name: "optionListId", label: "Lista reutilizavel", type: "select", options: () => getOptionLists().map((item) => ({ value: item.id, label: item.name })), visibleWhen: (values) => values.fieldType !== "parameter" && values.sourceType === "list", optionLabel: "Selecione uma lista" },
        { name: "dataSourceId", label: "Fonte de dados", type: "select", options: () => getDataSources().map((item) => ({ value: item.id, label: item.name })), visibleWhen: (values) => values.fieldType !== "parameter" && values.sourceType === "data_source", optionLabel: "Selecione uma fonte" },
        { name: "required", label: options.requiredLabel || "Obrigatorio", type: "checkbox", defaultValue: false },
        { name: "optionsText", label: "Opcoes manuais", type: "textarea", width: "full", rows: 4, helpText: "Informe uma opcao por linha ou separadas por virgula.", visibleWhen: (values) => values.fieldType === "option" && values.sourceType === "manual" },
        { name: "description", label: "Descricao", type: "textarea", width: "full", rows: 4, helpText: "Descricao do " + entityLabel + "." },
    ];

    if (options.includeWeight) {
        descriptors.splice(6, 0, { name: "weight", label: "Peso", type: "number", decimals: 0, min: 0, step: 1, defaultValue: 0, helpText: "Peso usado no calculo automatico da prioridade das regras." });
    }

    if (options.includeDependencies) {
        descriptors.splice(8, 0, {
            name: "dependsOnConditionId",
            label: "Depende da condicao",
            type: "select",
            options: () => getConditions()
                .filter((item) => !options.editingId || Number(item.id) !== Number(options.editingId))
                .map((item) => ({ value: item.id, label: item.name })),
            optionLabel: "Sem dependencia",
            helpText: "Use com listas dependentes. Ex.: Cidade depende de Estado; o item da cidade deve ter Valor pai igual ao valor do estado.",
        });
    }

    if (options.includeMultipleValues) {
        descriptors.splice(7, 0, {
            name: "multipleValues",
            label: "Multiplos valores",
            type: "checkbox",
            defaultValue: false,
            visibleWhen: (values) => values.fieldType === "option",
        });
    }

    return descriptors;
}

function defaultFieldDefinition() {
    return {
        code: "",
        name: "",
        fieldType: "text",
        sourceType: "manual",
        optionListId: null,
        dataSourceId: null,
        referencedParameterId: null,
        dependsOnConditionId: null,
        required: false,
        weight: 0,
        multipleValues: false,
        optionsText: "",
        description: "",
    };
}

function serializeFieldDefinition(values, parameterId, options = {}) {
    const normalizedSourceType = options.forceOptionSourceList && values.fieldType === "option"
        ? "list"
        : (values.fieldType === "parameter" ? "manual" : (values.sourceType || "manual"));

    if (values.fieldType === "parameter" && !values.referencedParameterId) {
        throw new Error("Selecione o parametro referenciado na condicao.");
    }

    if (values.fieldType !== "parameter" && normalizedSourceType === "list" && !values.optionListId) {
        throw new Error("Selecione a lista reutilizavel do campo.");
    }

    if (values.fieldType !== "parameter" && normalizedSourceType === "data_source" && !values.dataSourceId) {
        throw new Error("Selecione a fonte de dados do campo.");
    }

    if (options.allowParameterType === false && values.fieldType === "parameter") {
        throw new Error("Campo de resultado nao pode usar o tipo parametro.");
    }

    return {
        parameter: buildResourceIri(runtimeConfig.apiBaseUrl, "parameters", parameterId),
        code: normalizeCode(values.code || values.name),
        name: trimText(values.name),
        fieldType: values.fieldType || "text",
        sourceType: normalizedSourceType,
        optionList: values.fieldType !== "parameter" && normalizedSourceType === "list" && values.optionListId ? buildResourceIri(runtimeConfig.apiBaseUrl, "option_lists", values.optionListId) : null,
        dataSource: values.fieldType !== "parameter" && normalizedSourceType === "data_source" && values.dataSourceId ? buildResourceIri(runtimeConfig.apiBaseUrl, "data_sources", values.dataSourceId) : null,
        referencedParameter: values.fieldType === "parameter" && values.referencedParameterId ? buildResourceIri(runtimeConfig.apiBaseUrl, "parameters", values.referencedParameterId) : null,
        dependsOnCondition: options.includeDependencies && values.dependsOnConditionId ? buildResourceIri(runtimeConfig.apiBaseUrl, "conditions", values.dependsOnConditionId) : null,
        required: Boolean(values.required),
        weight: options.includeWeight ? readInteger(values.weight, 0) : undefined,
        multipleValues: options.includeMultipleValues ? (values.fieldType === "option" ? Boolean(values.multipleValues) : false) : undefined,
        options: values.fieldType === "option" && normalizedSourceType === "manual" ? parseOptions(values.optionsText) : [],
        description: trimNullableText(values.description),
    };
}

function showApiRequestError(message) {
    if (runtimeConfig.mode !== "api") {
        return;
    }

    const banner = $("#apiRequestErrorBanner");
    if (!banner.length) {
        return;
    }

    banner.text(message || "Nao foi possivel carregar os dados da API.").removeClass("is-hidden");
}

function hideApiRequestError() {
    const banner = $("#apiRequestErrorBanner");
    if (!banner.length) {
        return;
    }

    banner.addClass("is-hidden").text("");
}

async function withGlobalPageLoading(message, callback) {
    showGlobalLoading(message);
    try {
        return await callback();
    } finally {
        hideGlobalLoading();
    }
}

function ensureGlobalLoadingOverlay() {
    if ($("#appLoadingOverlay").length) {
        return;
    }

    $("body").prepend([
        '<div id="appLoadingOverlay" class="parameter-loading-overlay is-hidden" aria-hidden="true">',
        '    <div class="parameter-loading-card" role="status" aria-live="polite">',
        '        <div class="parameter-loading-visual" aria-hidden="true">',
        '            <span class="parameter-loading-orbit orbit-one"></span>',
        '            <span class="parameter-loading-orbit orbit-two"></span>',
        '            <span class="parameter-loading-core">',
        '                <span class="parameter-loading-card-line short"></span>',
        '                <span class="parameter-loading-card-line"></span>',
        '                <span class="parameter-loading-card-line"></span>',
        '            </span>',
        '        </div>',
        '        <strong>Processando dados</strong>',
        '        <p id="appLoadingMessage">Aguarde a conclusao do processamento.</p>',
        '    </div>',
        '</div>',
    ].join(""));
}

function showGlobalLoading(message) {
    ensureGlobalLoadingOverlay();

    const overlay = $("#appLoadingOverlay");
    state.globalLoadingDepth += 1;
    $("#appLoadingMessage").text(message || "Aguarde a conclusao do processamento.");
    overlay.removeClass("is-hidden").attr("aria-hidden", "false");
}

function hideGlobalLoading() {
    const overlay = $("#appLoadingOverlay");
    if (!overlay.length) {
        return;
    }

    state.globalLoadingDepth = Math.max(0, state.globalLoadingDepth - 1);
    if (state.globalLoadingDepth > 0) {
        return;
    }

    overlay.addClass("is-hidden").attr("aria-hidden", "true");
}

function notify(message, type) {
    if (state.notification) {
        state.notification.show(String(message || "Operacao concluida."), type || "info");
        return;
    }

    window.alert(String(message || "Operacao concluida."));
}

function handleError(error) {
    console.error(error);
    const message = normalizeErrorMessage(error);
    notify(message, isExpectedUserFacingError(message) ? "warning" : "error");
}

function mountTypedInput(container, field, initialValue, options = {}) {
    const host = $(container);
    host.empty();

    const normalizedInitialValue = initialValue == null ? null : normalizeInputValueByType(field.fieldType, initialValue);
    const optionItems = getFieldOptions(field);
    const optionLabel = options.optionLabel === undefined ? "Selecione" : options.optionLabel;

    if (field.fieldType === "parameter") {
        return mountParameterRuleInput(host, field, normalizedInitialValue, options);
    }

    const input = $('<input>');
    host.append(input);

    if (field.fieldType === "boolean") {
        const widgetConfig = {
            dataTextField: "label",
            dataValueField: "value",
            dataSource: [
                { value: "true", label: "Sim" },
                { value: "false", label: "Nao" },
            ],
        };
        if (optionLabel != null) {
            widgetConfig.optionLabel = optionLabel;
        }

        input.kendoDropDownList(widgetConfig);
        const widget = input.data("kendoDropDownList");
        widget.value(normalizedInitialValue == null ? "" : String(normalizedInitialValue));
        return { kind: "boolean", widget, fieldType: field.fieldType };
    }

    if ((options.multiple || field.multipleValues) && field.fieldType === "option" && optionItems.length) {
        input.kendoMultiSelect({
            dataTextField: "label",
            dataValueField: "value",
            dataSource: optionItems,
            placeholder: "Selecione um ou mais valores",
            valuePrimitive: true,
        });
        const widget = input.data("kendoMultiSelect");
        widget.value(Array.isArray(normalizedInitialValue) ? normalizedInitialValue.map((item) => String(item)) : normalizedInitialValue == null ? [] : [String(normalizedInitialValue)]);
        return { kind: "multioption", widget, fieldType: field.fieldType };
    }

    if (field.fieldType === "option" && optionItems.length) {
        const widgetConfig = {
            dataTextField: "label",
            dataValueField: "value",
            dataSource: optionItems,
        };
        if (optionLabel != null) {
            widgetConfig.optionLabel = optionLabel;
        }

        input.kendoDropDownList(widgetConfig);
        const widget = input.data("kendoDropDownList");
        widget.value(normalizedInitialValue == null ? "" : String(normalizedInitialValue));
        return { kind: "option", widget, fieldType: field.fieldType };
    }

    if (field.fieldType === "number") {
        input.kendoNumericTextBox({ spinners: false, format: "n4", decimals: 4, value: normalizedInitialValue == null ? null : Number(normalizedInitialValue) });
        return { kind: "number", widget: input.data("kendoNumericTextBox"), fieldType: field.fieldType };
    }

    if (field.fieldType === "date") {
        input.kendoDatePicker({ format: "dd/MM/yyyy", value: normalizedInitialValue ? kendo.parseDate(normalizedInitialValue) : null });
        return { kind: "date", widget: input.data("kendoDatePicker"), fieldType: field.fieldType };
    }

    input.kendoTextBox({ placeholder: getValuePlaceholder(field) });
    const widget = input.data("kendoTextBox");
    widget.value(normalizedInitialValue == null ? "" : String(normalizedInitialValue));
    return { kind: "text", widget, fieldType: field.fieldType };
}

function mountParameterRuleInput(host, field, initialValue, options = {}) {
    const wrapper = $('<div class="parameter-rule-input"></div>');
    const display = $('<div class="parameter-rule-display"></div>');
    const actions = $('<div class="button-row wrap"></div>');
    const searchButtonElement = $('<button type="button">Buscar regra</button>');
    const clearButtonElement = $('<button type="button">Limpar</button>');

    actions.append(searchButtonElement, clearButtonElement);
    wrapper.append(display, actions);
    host.append(wrapper);

    const fieldRef = {
        kind: "parameter_rule",
        fieldType: field.fieldType,
        field,
        value: null,
        display,
        searchButton: null,
        clearButton: null,
    };

    searchButtonElement.kendoButton({
        icon: "search",
        click: async () => {
            try {
                const selection = await openRuleLookupWindow(field, fieldRef.value);
                if (!selection) {
                    return;
                }

                setTypedFieldValue(fieldRef, selection.id);
                if (typeof options.onChange === "function") {
                    options.onChange(fieldRef.value);
                }
            } catch (error) {
                handleError(error);
            }
        },
    });
    clearButtonElement.kendoButton({
        icon: "x",
        click: () => {
            setTypedFieldValue(fieldRef, null);
            if (typeof options.onChange === "function") {
                options.onChange(fieldRef.value);
            }
        },
    });

    fieldRef.searchButton = searchButtonElement.data("kendoButton");
    fieldRef.clearButton = clearButtonElement.data("kendoButton");
    setTypedFieldValue(fieldRef, initialValue);

    return fieldRef;
}

function refreshParameterRuleFieldDisplay(fieldRef) {
    if (!fieldRef || fieldRef.kind !== "parameter_rule") {
        return;
    }

    const referencedParameterId = readInteger(fieldRef.field && fieldRef.field.referencedParameterId, null);
    if (!referencedParameterId) {
        fieldRef.display.text("Selecione o parametro referenciado nesta condicao.");
        if (fieldRef.searchButton) {
            fieldRef.searchButton.enable(false);
        }
        if (fieldRef.clearButton) {
            fieldRef.clearButton.enable(false);
        }
        return;
    }

    if (fieldRef.searchButton) {
        fieldRef.searchButton.enable(true);
    }
    if (fieldRef.clearButton) {
        fieldRef.clearButton.enable(fieldRef.value != null);
    }

    if (fieldRef.value == null) {
        fieldRef.display.text("Nenhuma regra selecionada.");
        return;
    }

    fieldRef.display.text(resolveRuleLookupSelectionLabel(referencedParameterId, fieldRef.value));
}

function readTypedFieldValue(fieldRef) {
    if (!fieldRef) {
        return null;
    }

    if (fieldRef.kind === "parameter_rule") {
        return fieldRef.value == null ? null : Number(fieldRef.value);
    }

    if (!fieldRef.widget) {
        return null;
    }

    switch (fieldRef.kind) {
        case "boolean": {
            const value = fieldRef.widget.value();
            if (value === "") {
                return null;
            }
            return value === "true";
        }
        case "option": {
            const value = fieldRef.widget.value();
            return value === "" ? null : value;
        }
        case "multioption": {
            const value = fieldRef.widget.value();
            return Array.isArray(value) && value.length ? value : null;
        }
        case "number": {
            const value = fieldRef.widget.value();
            return value == null || value === "" ? null : Number(value);
        }
        case "date": {
            const value = fieldRef.widget.value();
            return value ? kendo.toString(value, "yyyy-MM-dd") : null;
        }
        default: {
            const value = fieldRef.widget.value();
            return isBlank(value) ? null : String(value).trim();
        }
    }
}

function setTypedFieldValue(fieldRef, value) {
    if (!fieldRef) {
        return;
    }

    if (fieldRef.kind === "parameter_rule") {
        fieldRef.value = readInteger(value, null);
        refreshParameterRuleFieldDisplay(fieldRef);
        return;
    }

    if (!fieldRef.widget) {
        return;
    }

    switch (fieldRef.kind) {
        case "boolean":
        case "option":
            fieldRef.widget.value(value == null ? "" : String(value));
            break;
        case "multioption":
            fieldRef.widget.value(Array.isArray(value) ? value : value == null ? [] : [String(value)]);
            break;
        case "number":
            fieldRef.widget.value(value == null ? null : Number(value));
            break;
        case "date":
            fieldRef.widget.value(value ? kendo.parseDate(value) : null);
            break;
        default:
            fieldRef.widget.value(value == null ? "" : String(value));
            break;
    }
}

function getFieldOptions(field) {
    if (field.sourceType === "list" && field.optionListId) {
        return getOptionListItemsByList(field.optionListId)
            .filter((item) => item.active)
            .map((item) => ({ value: item.value, label: item.label }));
    }

    if (Array.isArray(field.options) && field.options.length) {
        return field.options.map((item) => ({ value: item, label: item }));
    }

    return [];
}

function getFieldTypeLabel(value) {
    const item = FIELD_TYPES.find((entry) => entry.value === value);
    return item ? item.label : value || "-";
}

function getSourceTypeLabel(value) {
    const item = SOURCE_TYPES.find((entry) => entry.value === value);
    return item ? item.label : value || "-";
}

function getApiAuthTypeLabel(value) {
    const item = API_AUTH_TYPES.find((entry) => entry.value === value);
    return item ? item.label : value || "-";
}

function buildSourceLabel(field) {
    if (field.fieldType === "parameter") {
        return "Parametro: " + (resolveParameterName(field.referencedParameterId) || "Nao vinculado");
    }

    if (field.sourceType === "list") {
        return getSourceTypeLabel(field.sourceType) + ": " + resolveOptionListName(field.optionListId);
    }

    if (field.sourceType === "data_source") {
        return getSourceTypeLabel(field.sourceType) + ": " + resolveDataSourceName(field.dataSourceId);
    }

    if (field.fieldType === "option" && Array.isArray(field.options) && field.options.length) {
        return "Manual: " + field.options.join(", ");
    }

    return getSourceTypeLabel(field.sourceType);
}

function buildOutcomeSummary(resultValues) {
    return buildOutcomeSummaryWithFields(resultValues, getResultFields());
}

function buildValidationRuleTargetLabel(rule) {
    if (!rule) {
        return "-";
    }

    const label = rule.targetType === "result"
        ? resolveResultFieldName(rule.targetFieldId)
        : resolveConditionName(rule.targetFieldId);

    return (rule.targetType === "result" ? "Resultado: " : "Condicao: ") + (label || "-");
}

function buildValidationRuleCriteriaSummary(criteria) {
    if (!Array.isArray(criteria) || !criteria.length) {
        return "-";
    }

    return criteria.map((criterion) => {
        const sourceType = criterion.sourceType === "result" ? "Resultado" : "Condicao";
        const fieldName = criterion.sourceType === "result"
            ? resolveResultFieldName(criterion.sourceId)
            : resolveConditionName(criterion.sourceId);
        const operator = OPERATORS.find((item) => item.value === criterion.operator);
        const value = criterion.operator === "is_true" || criterion.operator === "is_false" ? "" : " " + formatTypedOutputValue(criterion.value);
        return sourceType + " " + (fieldName || "removido") + " " + (operator ? operator.label : criterion.operator) + value;
    }).join("; ");
}

function buildOutcomeSummaryWithFields(resultValues, resultFields) {
    if (!Array.isArray(resultValues) || !resultValues.length) {
        return "Sem valores configurados";
    }

    return resultValues.map((entry) => {
        const field = (resultFields || []).find((item) => String(item.id) === String(entry.resultFieldId));
        return (field ? field.name : "Campo removido") + ": " + formatTypedOutputValue(entry.value);
    }).join(" | ");
}

function buildClauseSummary(clauses) {
    return buildClauseSummaryWithConditions(clauses, getConditions());
}

function buildClauseSummaryWithConditions(clauses, conditions) {
    if (!Array.isArray(clauses) || !clauses.length) {
        return "Sem clausulas";
    }

    return clauses.map((clause) => {
        const condition = (conditions || []).find((item) => Number(item.id) === Number(clause.conditionId));
        const operator = OPERATORS.find((item) => item.value === clause.operator);
        const right = clause.operator === "is_true" || clause.operator === "is_false"
            ? ""
            : " " + formatConditionComparisonValue(condition, clause.comparisonValue);
        return (condition ? condition.name : "Condicao removida") + " " + (operator ? operator.label : clause.operator) + right;
    }).join(" | ");
}

function formatConditionComparisonValue(condition, value) {
    if (condition && condition.fieldType === "parameter") {
        return resolveRuleLookupSelectionLabel(condition.referencedParameterId, value);
    }

    return formatTypedOutputValue(value);
}

function buildRuleValidityLabel(rule) {
    const validFrom = rule && rule.validFrom ? formatDateTime(rule.validFrom) : "-";
    const validUntil = rule && rule.validUntil ? formatDateTime(rule.validUntil) : "Sem fim";
    return validFrom + " ate " + validUntil;
}

function formatManualPriority(value) {
    const normalized = normalizeManualPriority(value);
    return normalized == null ? "Automatica" : String(normalized);
}

function resolveRuleCalculatedPriority(rule) {
    if (rule && rule.calculatedPriority != null && rule.calculatedPriority !== "") {
        return readInteger(rule.calculatedPriority, 0);
    }

    return buildRulePrioritySnapshot(rule ? rule.clauses : [], rule ? rule.priority : null).calculated;
}

function resolveRuleConsideredPriority(rule) {
    if (rule && rule.consideredPriority != null && rule.consideredPriority !== "") {
        return readInteger(rule.consideredPriority, 0);
    }

    return buildRulePrioritySnapshot(rule ? rule.clauses : [], rule ? rule.priority : null).considered;
}

function resolveRuleSpecificConditionCount(rule) {
    if (rule && rule.specificConditionCount != null && rule.specificConditionCount !== "") {
        return readInteger(rule.specificConditionCount, 0);
    }

    return buildRulePrioritySnapshot(rule ? rule.clauses : [], rule ? rule.priority : null).specificConditionCount;
}

function compareRulesByPriority(left, right) {
    return resolveRuleConsideredPriority(right) - resolveRuleConsideredPriority(left)
        || resolveRuleCalculatedPriority(right) - resolveRuleCalculatedPriority(left)
        || compareDateDesc(left.validFrom || 0, right.validFrom || 0)
        || Number(right.id || 0) - Number(left.id || 0);
}

function buildDatabaseRepositorySummary(item) {
    const parts = [item.host || "localhost"];
    if (item.port) {
        parts.push(String(item.port));
    }
    if (item.databaseName) {
        parts.push(item.databaseName);
    }
    return parts.join(" / ");
}

function buildDataSourceSummary(item) {
    if (item.repositoryType === "db") {
        return item.sqlQuery || "Sem SQL informado";
    }

    return [item.rootTag, item.labelTag, item.valueTag].filter(Boolean).join(" / ") || "Sem tags configuradas";
}

function resolveOptionListName(id) {
    const list = state.resources.optionLists.find((item) => Number(item.id) === Number(id));
    return list ? list.name : "Lista nao vinculada";
}

function resolveDataSourceName(id) {
    const dataSource = state.resources.dataSources.find((item) => Number(item.id) === Number(id));
    return dataSource ? dataSource.name : "Fonte nao vinculada";
}

function resolveOutcomeName(id) {
    const outcome = state.resources.outcomes.find((item) => Number(item.id) === Number(id));
    return outcome ? outcome.name : "Combinacao nao vinculada";
}

function resolveConditionName(id) {
    const condition = state.resources.conditions.find((item) => Number(item.id) === Number(id));
    return condition ? condition.name : "";
}

function resolveResultFieldName(id) {
    const resultField = state.resources.resultFields.find((item) => Number(item.id) === Number(id));
    return resultField ? resultField.name : "";
}

function resolveOutcomeCode(id) {
    const outcome = state.resources.outcomes.find((item) => Number(item.id) === Number(id));
    return outcome ? outcome.code : "";
}

function resolveParameterName(id) {
    const parameter = state.resources.parameters.find((item) => Number(item.id) === Number(id));
    return parameter ? parameter.name : "";
}

function resolveSubscriberName(id) {
    const subscriber = state.resources.subscribers.find((item) => Number(item.id) === Number(id));
    return subscriber ? subscriber.name : "";
}

function resolveRuleName(id) {
    const rule = state.resources.rules.find((item) => Number(item.id) === Number(id));
    return rule ? rule.name : "";
}

function resolveRuleLookupSelectionLabel(parameterId, ruleId) {
    const parameterRule = state.resources.rules.find((item) => Number(item.id) === Number(ruleId) && Number(item.parameterId) === Number(parameterId));
    if (!parameterRule) {
        return ruleId == null || ruleId === "" ? "Nenhuma regra selecionada." : "Regra #" + String(ruleId);
    }

    const outcomeName = resolveOutcomeName(parameterRule.outcomeId);
    return parameterRule.name + (outcomeName ? " | " + outcomeName : "");
}

function resolveDataSourceRepositoryName(item) {
    if (item.repositoryType === "db") {
        const repository = state.resources.databaseRepositories.find((entry) => Number(entry.id) === Number(item.databaseRepositoryId));
        return repository ? repository.name : "Repositorio BD nao vinculado";
    }

    const repository = state.resources.apiRepositories.find((entry) => Number(entry.id) === Number(item.apiRepositoryId));
    return repository ? repository.name : "Repositorio API nao vinculado";
}

function formatTypedOutputValue(value) {
    if (value == null || value === "") {
        return "-";
    }

    if (Array.isArray(value)) {
        return value.length ? value.map((item) => formatTypedOutputValue(item)).join(", ") : "-";
    }

    if (typeof value === "boolean") {
        return value ? "Sim" : "Nao";
    }

    return String(value);
}

function getValuePlaceholder(field) {
    switch (field.fieldType) {
        case "number": return "Informe um numero";
        case "boolean": return "Selecione Sim ou Nao";
        case "date": return "Selecione uma data";
        case "option": return "Escolha uma opcao";
        case "parameter": return "Escolha uma regra do parametro";
        default: return field.description || "Digite um valor";
    }
}

function createRestApi(apiBaseUrl) {
    return {
        listParameterGroups: () => listResource(apiBaseUrl, "parameter_groups", deserializeParameterGroup),
        createParameterGroup: (payload) => createResource(apiBaseUrl, "parameter_groups", payload, deserializeParameterGroup),
        updateParameterGroup: (id, payload) => updateResource(apiBaseUrl, "parameter_groups", id, payload, deserializeParameterGroup),
        deleteParameterGroup: (id) => deleteResource(apiBaseUrl, "parameter_groups", id),

        listParameters: (filters = {}) => listResource(apiBaseUrl, "parameters", deserializeParameter, Object.assign({ includeDeactivated: true }, filters)),
        listParametersPage: (filters = {}) => listResourcePage(apiBaseUrl, "parameters", deserializeParameter, filters),
        createParameter: (payload) => createResource(apiBaseUrl, "parameters", payload, deserializeParameter),
        updateParameter: (id, payload) => updateResource(apiBaseUrl, "parameters", id, payload, deserializeParameter),
        deleteParameter: (id) => deleteResource(apiBaseUrl, "parameters", id),

        listConditions: (filters = {}) => listResource(apiBaseUrl, "conditions", deserializeCondition, filters),
        listConditionsPage: (filters = {}) => listResourcePage(apiBaseUrl, "conditions", deserializeCondition, filters),
        createCondition: (payload) => createResource(apiBaseUrl, "conditions", payload, deserializeCondition),
        updateCondition: (id, payload) => updateResource(apiBaseUrl, "conditions", id, payload, deserializeCondition),
        deleteCondition: (id) => deleteResource(apiBaseUrl, "conditions", id),

        listResultFields: () => listResource(apiBaseUrl, "result_fields", deserializeResultField),
        createResultField: (payload) => createResource(apiBaseUrl, "result_fields", payload, deserializeResultField),
        updateResultField: (id, payload) => updateResource(apiBaseUrl, "result_fields", id, payload, deserializeResultField),
        deleteResultField: (id) => deleteResource(apiBaseUrl, "result_fields", id),

        listOutcomes: () => listResource(apiBaseUrl, "outcomes", deserializeOutcome),
        createOutcome: (payload) => createResource(apiBaseUrl, "outcomes", payload, deserializeOutcome),
        updateOutcome: (id, payload) => updateResource(apiBaseUrl, "outcomes", id, payload, deserializeOutcome),
        deleteOutcome: (id) => deleteResource(apiBaseUrl, "outcomes", id),

        listValidationRules: () => listResource(apiBaseUrl, "value_validation_rules", deserializeValidationRule),
        createValidationRule: (payload) => createResource(apiBaseUrl, "value_validation_rules", payload, deserializeValidationRule),
        updateValidationRule: (id, payload) => updateResource(apiBaseUrl, "value_validation_rules", id, payload, deserializeValidationRule),
        deleteValidationRule: (id) => deleteResource(apiBaseUrl, "value_validation_rules", id),

        listRules: () => listResource(apiBaseUrl, "decision_rules", deserializeRule),
        createRule: (payload) => createResource(apiBaseUrl, "decision_rules", payload, deserializeRule),
        updateRule: async () => { throw new Error("Regras nao podem ser alteradas. Crie uma nova versao com outra vigencia."); },
        expireRule: async (id, payload) => deserializeRule(await requestJson(buildItemUrl(apiBaseUrl, "decision_rules", id) + "/expire", { method: "POST", body: payload })),
        deleteRule: (id) => deleteResource(apiBaseUrl, "decision_rules", id),

        listEvaluations: () => listResource(apiBaseUrl, "decision_evaluations", deserializeEvaluation),
        resolveEvaluation: async (payload) => deserializeEvaluation(await requestJson(buildCollectionUrl(apiBaseUrl, "decision_evaluations") + "/resolve", { method: "POST", body: payload })),
        listRuleLookupAuditLogs: (filters) => listRuleLookupAuditLogs(apiBaseUrl, filters),

        listOptionLists: () => listResource(apiBaseUrl, "option_lists", deserializeOptionList),
        createOptionList: (payload) => createResource(apiBaseUrl, "option_lists", payload, deserializeOptionList),
        updateOptionList: (id, payload) => updateResource(apiBaseUrl, "option_lists", id, payload, deserializeOptionList),
        deleteOptionList: (id) => deleteResource(apiBaseUrl, "option_lists", id),

        listOptionListItems: () => listResource(apiBaseUrl, "option_list_items", deserializeOptionListItem),
        createOptionListItem: (payload) => createResource(apiBaseUrl, "option_list_items", payload, deserializeOptionListItem),
        updateOptionListItem: (id, payload) => updateResource(apiBaseUrl, "option_list_items", id, payload, deserializeOptionListItem),
        deleteOptionListItem: (id) => deleteResource(apiBaseUrl, "option_list_items", id),

        listDatabaseRepositories: () => listResource(apiBaseUrl, "database_repositories", deserializeDatabaseRepository),
        createDatabaseRepository: (payload) => createResource(apiBaseUrl, "database_repositories", payload, deserializeDatabaseRepository),
        updateDatabaseRepository: (id, payload) => updateResource(apiBaseUrl, "database_repositories", id, payload, deserializeDatabaseRepository),
        deleteDatabaseRepository: (id) => deleteResource(apiBaseUrl, "database_repositories", id),

        listApiRepositories: () => listResource(apiBaseUrl, "api_repositories", deserializeApiRepository),
        createApiRepository: (payload) => createResource(apiBaseUrl, "api_repositories", payload, deserializeApiRepository),
        updateApiRepository: (id, payload) => updateResource(apiBaseUrl, "api_repositories", id, payload, deserializeApiRepository),
        deleteApiRepository: (id) => deleteResource(apiBaseUrl, "api_repositories", id),

        listDataSources: () => listResource(apiBaseUrl, "data_sources", deserializeDataSource),
        createDataSource: (payload) => createResource(apiBaseUrl, "data_sources", payload, deserializeDataSource),
        updateDataSource: (id, payload) => updateResource(apiBaseUrl, "data_sources", id, payload, deserializeDataSource),
        deleteDataSource: (id) => deleteResource(apiBaseUrl, "data_sources", id),

        listSystemSettings: () => listResource(apiBaseUrl, "system_settings", deserializeSystemSetting),
        createSystemSetting: (payload) => createResource(apiBaseUrl, "system_settings", payload, deserializeSystemSetting),
        updateSystemSetting: (id, payload) => updateResource(apiBaseUrl, "system_settings", id, payload, deserializeSystemSetting),

        listSystemTenants: () => listResource(apiBaseUrl, "tenant_provider/tenants", deserializeSystemTenant),

        listSubscribers: () => listResource(apiBaseUrl, "subscribers", deserializeSubscriber),
        createSubscriber: (payload) => createResource(apiBaseUrl, "subscribers", payload, deserializeSubscriber),
        updateSubscriber: (id, payload) => updateResource(apiBaseUrl, "subscribers", id, payload, deserializeSubscriber),
        deleteSubscriber: (id) => deleteResource(apiBaseUrl, "subscribers", id),

        listSubscriberConnections: () => listResource(apiBaseUrl, "subscriber_connections", deserializeSubscriberConnection),
        createSubscriberConnection: (payload) => createResource(apiBaseUrl, "subscriber_connections", payload, deserializeSubscriberConnection),
        updateSubscriberConnection: (id, payload) => updateResource(apiBaseUrl, "subscriber_connections", id, payload, deserializeSubscriberConnection),
        deleteSubscriberConnection: (id) => deleteResource(apiBaseUrl, "subscriber_connections", id),

        listSynchronizationPolicies: () => listResource(apiBaseUrl, "synchronization_policies", deserializeSynchronizationPolicy),
        createSynchronizationPolicy: (payload) => createResource(apiBaseUrl, "synchronization_policies", payload, deserializeSynchronizationPolicy),
        updateSynchronizationPolicy: (id, payload) => updateResource(apiBaseUrl, "synchronization_policies", id, payload, deserializeSynchronizationPolicy),
        deleteSynchronizationPolicy: (id) => deleteResource(apiBaseUrl, "synchronization_policies", id),

        listSynchronizationPendings: () => listResource(apiBaseUrl, "synchronization_pendings", deserializeSynchronizationPending),
        createSynchronizationPending: (payload) => createResource(apiBaseUrl, "synchronization_pendings", payload, deserializeSynchronizationPending),
        updateSynchronizationPending: (id, payload) => updateResource(apiBaseUrl, "synchronization_pendings", id, payload, deserializeSynchronizationPending),
        deleteSynchronizationPending: (id) => deleteResource(apiBaseUrl, "synchronization_pendings", id),
        acceptSynchronizationPending: (id, subscriberCode) => requestJson(buildItemUrl(apiBaseUrl, "subscriber_sync/pending", id) + "/accept", { method: "POST", body: { subscriberCode } }),
        rejectSynchronizationPending: (id, subscriberCode, message) => requestJson(buildItemUrl(apiBaseUrl, "subscriber_sync/pending", id) + "/reject", { method: "POST", body: { subscriberCode, message } }),
        markSynchronizationPendingApplied: (id, subscriberCode) => requestJson(buildItemUrl(apiBaseUrl, "subscriber_sync/pending", id) + "/applied", { method: "POST", body: { subscriberCode } }),
        markSynchronizationPendingError: (id, subscriberCode, message) => requestJson(buildItemUrl(apiBaseUrl, "subscriber_sync/pending", id) + "/error", { method: "POST", body: { subscriberCode, message } }),
    };
}

async function listResource(apiBaseUrl, resourceName, deserialize, query = {}) {
    const data = await requestJson(buildCollectionUrlWithQuery(apiBaseUrl, resourceName, Object.assign({ pagination: false }, query)));
    return readHydraCollection(data).map((item) => deserialize(item)).sort(defaultSortForResource(resourceName));
}

async function listResourcePage(apiBaseUrl, resourceName, deserialize, query = {}) {
    const page = Math.max(1, Number(query.page) || 1);
    const itemsPerPage = Math.max(1, Number(query.itemsPerPage) || 10);
    const params = Object.assign({}, query, { page, itemsPerPage });
    delete params.pagination;

    const data = await requestJson(buildCollectionUrlWithQuery(apiBaseUrl, resourceName, params));
    return {
        items: readHydraCollection(data).map((item) => deserialize(item)),
        totalItems: readHydraTotalItems(data),
        page,
        itemsPerPage,
    };
}

async function listRuleLookupAuditLogs(apiBaseUrl, filters) {
    const params = new URLSearchParams();
    if (filters && filters.parameterId) {
        params.set("parameterId", String(filters.parameterId));
    }
    if (filters && filters.ruleId) {
        params.set("ruleId", String(filters.ruleId));
    }
    if (filters && filters.limit) {
        params.set("limit", String(filters.limit));
    }

    const url = buildCollectionUrl(apiBaseUrl, "rule_lookup_audit_logs") + (params.toString() ? "?" + params.toString() : "");
    const data = await requestJson(url);
    return readHydraCollection(data).map(deserializeRuleLookupAuditLog);
}

async function createResource(apiBaseUrl, resourceName, payload, deserialize) {
    const data = await requestJson(buildCollectionUrl(apiBaseUrl, resourceName), { method: "POST", body: payload });
    return deserialize(data);
}

async function updateResource(apiBaseUrl, resourceName, id, payload, deserialize) {
    const data = await requestJson(buildItemUrl(apiBaseUrl, resourceName, id), { method: "PATCH", body: payload, contentType: "application/merge-patch+json" });
    return deserialize(data);
}

async function deleteResource(apiBaseUrl, resourceName, id) {
    await requestJson(buildItemUrl(apiBaseUrl, resourceName, id), { method: "DELETE" });
}

async function requestJson(url, options = {}) {
    const method = (options.method || "GET").toUpperCase();
    const headers = new Headers(options.headers || {});
    headers.set("Accept", "application/ld+json, application/json");
    if (options.body !== undefined && method !== "GET") {
        headers.set("Content-Type", options.contentType || (method === "PATCH" ? "application/merge-patch+json" : "application/json"));
    }

    let response;
    showGlobalLoading(options.loadingMessage || "Processando dados. Aguarde.");
    try {
        try {
            response = await fetchWithRetry(url, {
                method,
                headers,
                body: options.body !== undefined && method !== "GET" ? JSON.stringify(options.body) : undefined,
            }, { retries: method === "GET" ? 2 : 0, retryDelayMs: 250 });
        } catch (error) {
            showApiRequestError("Nao foi possivel acessar a API em " + url + ". Verifique se o backend esta online e se a URL base esta correta.");
            throw error;
        }

        const text = await response.text();
        let data = null;
        if (text) {
            try {
                data = JSON.parse(text);
            } catch (error) {
                if (!response.ok) {
                    const invalidMessage = "A API retornou uma resposta invalida em " + url + " (HTTP " + response.status + ").";
                    showApiRequestError(invalidMessage);
                    throw new Error(invalidMessage + " " + text);
                }
            }
        }

        if (!response.ok) {
            const apiMessage = readApiError(data) || "Falha ao acessar a API.";
            const message = apiMessage + " [HTTP " + response.status + " em " + url + "]";
            showApiRequestError(message);
            throw new Error(message);
        }

        hideApiRequestError();
        return data;
    } finally {
        hideGlobalLoading();
    }
}

async function fetchWithRetry(url, options, retryOptions = {}) {
    const retries = Math.max(0, Number(retryOptions.retries) || 0);
    const retryDelayMs = Math.max(0, Number(retryOptions.retryDelayMs) || 0);
    let lastError = null;

    for (let attempt = 0; attempt <= retries; attempt += 1) {
        try {
            return await fetch(url, options);
        } catch (error) {
            lastError = error;
            if (attempt >= retries) {
                break;
            }

            await delay(retryDelayMs);
        }
    }

    throw lastError || new Error("Falha ao acessar a API.");
}

function delay(timeoutMs) {
    return new Promise((resolve) => {
        window.setTimeout(resolve, timeoutMs);
    });
}

function buildCollectionUrl(apiBaseUrl, resourceName) {
    return String(apiBaseUrl || "").replace(/\/+$/, "") + "/" + String(resourceName || "").replace(/^\/+|\/+$/g, "");
}

function buildCollectionUrlWithQuery(apiBaseUrl, resourceName, query = {}) {
    const params = new URLSearchParams();
    Object.entries(query || {}).forEach(([key, value]) => {
        if (value == null || value === "") {
            return;
        }

        params.set(key, String(value));
    });

    const url = buildCollectionUrl(apiBaseUrl, resourceName);
    return params.toString() ? url + "?" + params.toString() : url;
}

function buildItemUrl(apiBaseUrl, resourceName, id) {
    return buildCollectionUrl(apiBaseUrl, resourceName) + "/" + id;
}

function buildResourceIri(apiBaseUrl, resourceName, id) {
    return getApiBasePath(apiBaseUrl) + "/" + String(resourceName || "").replace(/^\/+|\/+$/g, "") + "/" + id;
}

function getApiBasePath(apiBaseUrl) {
    const fallbackOrigin = typeof window !== "undefined" && window.location ? window.location.origin : "http://localhost";

    try {
        return new URL(String(apiBaseUrl || ""), fallbackOrigin).pathname.replace(/\/+$/, "");
    } catch (error) {
        return String(apiBaseUrl || "").replace(/\/+$/, "");
    }
}

function readHydraCollection(data) {
    if (!data) {
        return [];
    }
    if (Array.isArray(data["hydra:member"])) {
        return data["hydra:member"];
    }
    if (Array.isArray(data.member)) {
        return data.member;
    }
    return Array.isArray(data) ? data : [];
}

function readHydraTotalItems(data) {
    if (!data) {
        return 0;
    }

    if (typeof data["hydra:totalItems"] === "number") {
        return data["hydra:totalItems"];
    }

    if (typeof data.totalItems === "number") {
        return data.totalItems;
    }

    return readHydraCollection(data).length;
}

function readApiError(data) {
    if (!data) {
        return "";
    }

    if (Array.isArray(data.violations) && data.violations.length) {
        return data.violations.map((item) => item && item.message ? item.message : "").filter(Boolean).join(" ");
    }

    return data["hydra:description"] || data.description || data.detail || data.message || "";
}

function deserializeParameter(item) {
    const parameterGroupId = readRelationId(item.parameterGroup);
    const parameterGroupName = item.parameterGroup && typeof item.parameterGroup === "object" ? item.parameterGroup.name : "";

    return {
        id: readResourceId(item),
        code: item.code || "",
        name: item.name || "",
        parameterType: item.parameterType || "",
        parameterGroupId,
        groupName: item.groupName || parameterGroupName || "",
        ruleLookupCacheEnabled: item.ruleLookupCacheEnabled !== false,
        deactivationDate: item.deactivationDate || null,
        description: item.description || "",
    };
}

function deserializeRuleLookupAuditLog(item) {
    return {
        id: readResourceId(item),
        parameterId: Number(item.parameterId || 0),
        filterHash: item.filterHash || "",
        filterText: item.filterText || "",
        ruleId: item.ruleId == null ? null : Number(item.ruleId),
        lookupSource: item.lookupSource || "",
        matched: Boolean(item.matched),
        details: item.details && typeof item.details === "object" ? item.details : {},
        createdAt: item.createdAt || "",
    };
}

function deserializeSystemSetting(item) {
    return {
        id: readResourceId(item),
        code: item.code || "",
        name: item.name || "",
        value: item.value == null ? "" : String(item.value),
        description: item.description || "",
        updatedAt: item.updatedAt || "",
    };
}

function deserializeSystemTenant(item) {
    return {
        id: readResourceId(item),
        customCode: item.customCode || "",
        name: item.name || "",
        description: item.description || "",
        segmentName: item.segmentName || "",
        databaseName: item.databaseName || "",
        databasePath: item.databasePath || "",
        siStatus: item.siStatus || "active",
        startDate: item.startDate || null,
        endDate: item.endDate || null,
        systemTenantTemplateId: item.systemTenantTemplateId == null ? null : Number(item.systemTenantTemplateId),
    };
}

function deserializeSubscriber(item) {
    const systemTenantId = readRelationId(item.systemTenant);
    const systemTenant = item.systemTenant && typeof item.systemTenant === "object" ? item.systemTenant : null;

    return {
        id: readResourceId(item),
        code: item.code || "",
        name: item.name || "",
        active: item.active !== false,
        description: item.description || "",
        systemTenantId,
        tenantCustomCode: item.tenantCustomCode || (systemTenant ? systemTenant.customCode : ""),
        tenantName: item.tenantName || (systemTenant ? systemTenant.name : ""),
        createdAt: item.createdAt || "",
    };
}

function deserializeSubscriberConnection(item) {
    const subscriberId = readRelationId(item.subscriber);
    return {
        id: readResourceId(item),
        subscriberId,
        subscriberName: item.subscriber && typeof item.subscriber === "object" ? item.subscriber.name : "",
        code: item.code || "",
        name: item.name || "",
        connectionType: item.connectionType || "database",
        host: item.host || "",
        port: item.port == null ? null : Number(item.port),
        databaseName: item.databaseName || "",
        schemaName: item.schemaName || "param",
        username: item.username || "",
        passwordSecret: "",
        apiBaseUrl: item.apiBaseUrl || "",
        active: item.active !== false,
        validFrom: item.validFrom || "",
        validUntil: item.validUntil || "",
    };
}

function deserializeSynchronizationPolicy(item) {
    return {
        id: readResourceId(item),
        targetTable: item.targetTable || "",
        mode: item.mode || "independent",
        subscriberId: readRelationId(item.subscriber),
        parameterGroupId: readRelationId(item.parameterGroup),
        parameterType: item.parameterType || "",
        parameterId: readRelationId(item.parameter),
        requiresAcceptance: Boolean(item.requiresAcceptance),
        mandatory: Boolean(item.mandatory),
        active: item.active !== false,
        validFrom: item.validFrom || "",
        validUntil: item.validUntil || "",
        description: item.description || "",
    };
}

function deserializeSynchronizationPending(item) {
    return {
        id: readResourceId(item),
        subscriberId: readRelationId(item.subscriber),
        policyId: readRelationId(item.policy),
        parameterId: readRelationId(item.parameter),
        structureVersionId: readRelationId(item.structureVersion),
        ruleId: readRelationId(item.rule),
        status: item.status || "pending",
        operation: item.operation || "update",
        sourceObjectType: item.sourceObjectType || "",
        sourceObjectId: item.sourceObjectId == null ? null : Number(item.sourceObjectId),
        payload: item.payload && typeof item.payload === "object" ? item.payload : {},
        payloadText: JSON.stringify(item.payload && typeof item.payload === "object" ? item.payload : {}, null, 2),
        createdAt: item.createdAt || "",
        acceptedAt: item.acceptedAt || "",
        appliedAt: item.appliedAt || "",
        errorMessage: item.errorMessage || "",
    };
}

function deserializeParameterGroup(item) {
    return {
        id: readResourceId(item),
        code: item.code || "",
        name: item.name || "",
        description: item.description || "",
    };
}

function deserializeCondition(item) {
    return deserializeFieldDefinition(item);
}

function deserializeResultField(item) {
    return deserializeFieldDefinition(item);
}

function deserializeFieldDefinition(item) {
    return {
        id: readResourceId(item),
        parameterId: readRelationId(item.parameter),
        code: item.code || "",
        name: item.name || "",
        fieldType: item.fieldType || "text",
        sourceType: item.sourceType || "manual",
        optionListId: readRelationId(item.optionList),
        dataSourceId: readRelationId(item.dataSource),
        referencedParameterId: readRelationId(item.referencedParameter),
        dependsOnConditionId: readRelationId(item.dependsOnCondition),
        required: Boolean(item.required),
        multipleValues: Boolean(item.multipleValues),
        weight: readInteger(item.weight, 0),
        options: Array.isArray(item.options) ? item.options : [],
        optionsText: Array.isArray(item.options) ? item.options.join("\n") : "",
        description: item.description || "",
    };
}

function deserializeOutcome(item) {
    return {
        id: readResourceId(item),
        parameterId: readRelationId(item.parameter),
        code: item.code || "",
        name: item.name || "",
        description: item.description || "",
        resultValues: Array.isArray(item.resultValues) ? item.resultValues : [],
    };
}

function deserializeValidationRule(item) {
    const targetType = item.targetType || "condition";
    const targetFieldId = targetType === "result"
        ? readRelationId(item.targetResultField)
        : readRelationId(item.targetCondition);

    return {
        id: readResourceId(item),
        parameterId: readRelationId(item.parameter),
        code: item.code || "",
        name: item.name || "",
        active: item.active !== false,
        message: item.message || "",
        description: item.description || "",
        criteria: Array.isArray(item.criteria) ? item.criteria : [],
        targetType,
        targetFieldId,
        allowedValues: Array.isArray(item.allowedValues) ? item.allowedValues : [],
    };
}

function deserializeRule(item) {
    return {
        id: readResourceId(item),
        parameterId: readRelationId(item.parameter),
        name: item.name || "",
        description: item.description || "",
        priority: normalizeManualPriority(item.priority),
        calculatedPriority: readInteger(item.calculatedPriority, 0),
        consideredPriority: readInteger(item.consideredPriority, 0),
        specificConditionCount: readInteger(item.specificConditionCount, 0),
        active: Boolean(item.active),
        validFrom: item.validFrom || "",
        validUntil: item.validUntil || "",
        outcomeId: readRelationId(item.outcome),
        clauses: Array.isArray(item.clauses) ? item.clauses : [],
    };
}

function deserializeEvaluation(item) {
    const matchedOutcomeId = readRelationId(item.matchedOutcome);
    const matchedRuleId = readRelationId(item.matchedRule);

    return {
        id: readResourceId(item),
        parameterId: readRelationId(item.parameter),
        matched: Boolean(item.matched),
        matchedAt: item.matchedAt || new Date().toISOString(),
        matchedRuleId,
        matchedRuleName: item.matchedRuleName || (item.matchedRule && typeof item.matchedRule === "object" ? item.matchedRule.name : resolveRuleName(matchedRuleId)),
        matchedOutcomeId,
        matchedOutcomeName: item.matchedOutcomeName || (item.matchedOutcome && typeof item.matchedOutcome === "object" ? item.matchedOutcome.name : resolveOutcomeName(matchedOutcomeId)),
        matchedOutcomeCode: item.matchedOutcomeCode || (item.matchedOutcome && typeof item.matchedOutcome === "object" ? item.matchedOutcome.code : resolveOutcomeCode(matchedOutcomeId)),
        message: item.message || "",
        inputValues: Array.isArray(item.inputValues) ? item.inputValues : [],
        outputValues: Array.isArray(item.outputValues) ? item.outputValues : [],
    };
}

function deserializeOptionList(item) {
    return {
        id: readResourceId(item),
        code: item.code || "",
        name: item.name || "",
        description: item.description || "",
        itemCount: Array.isArray(item.items) ? item.items.length : 0,
    };
}

function deserializeOptionListItem(item) {
    return {
        id: readResourceId(item),
        optionListId: readRelationId(item.optionList),
        code: item.code || "",
        label: item.label || "",
        value: item.value || "",
        parentValue: item.parentValue || "",
        sortOrder: Number(item.sortOrder || 0),
        active: Boolean(item.active),
    };
}

function deserializeDatabaseRepository(item) {
    return {
        id: readResourceId(item),
        code: item.code || "",
        name: item.name || "",
        description: item.description || "",
        driver: item.driver || "pdo_mysql",
        host: item.host || "localhost",
        port: item.port == null ? null : Number(item.port),
        databaseName: item.databaseName || "",
        schemaName: item.schemaName || "",
        username: item.username || "",
        password: item.password || "",
    };
}

function deserializeApiRepository(item) {
    return {
        id: readResourceId(item),
        code: item.code || "",
        name: item.name || "",
        description: item.description || "",
        baseUrl: item.baseUrl || "",
        authType: item.authType || "none",
        username: item.username || "",
        password: item.password || "",
        token: item.token || "",
        headers: Array.isArray(item.headers) ? item.headers : [],
        headersText: Array.isArray(item.headers) ? item.headers.join("\n") : "",
    };
}

function deserializeDataSource(item) {
    return {
        id: readResourceId(item),
        code: item.code || "",
        name: item.name || "",
        description: item.description || "",
        repositoryType: item.repositoryType || (item.databaseRepository ? "db" : (item.apiRepository ? "api" : "db")),
        databaseRepositoryId: readRelationId(item.databaseRepository),
        apiRepositoryId: readRelationId(item.apiRepository),
        sqlQuery: item.sqlQuery || "",
        rootTag: item.rootTag || "",
        labelTag: item.labelTag || "",
        valueTag: item.valueTag || "",
        extraTags: Array.isArray(item.extraTags) ? item.extraTags : [],
        extraTagsText: Array.isArray(item.extraTags) ? item.extraTags.join("\n") : "",
    };
}

function defaultSortForResource(resourceName) {
    switch (resourceName) {
        case "decision_evaluations":
            return (left, right) => compareDateDesc(left.matchedAt, right.matchedAt);
        case "synchronization_pendings":
            return (left, right) => compareDateDesc(left.createdAt, right.createdAt);
        case "decision_rules":
            return compareRulesByPriority;
        default:
            return sortByName;
    }
}

function buildMockPagedResult(items, filters = {}) {
    const page = Math.max(1, Number(filters.page) || 1);
    const itemsPerPage = Math.max(1, Number(filters.itemsPerPage) || 10);
    const start = (page - 1) * itemsPerPage;

    return {
        items: clone((items || []).slice(start, start + itemsPerPage)),
        totalItems: (items || []).length,
        page,
        itemsPerPage,
    };
}

function filterMockParameters(items, filters = {}) {
    if (filters.includeDeactivated) {
        return items;
    }

    return items.filter((item) => !isParameterDeactivated(item));
}

function filterMockConditions(items, filters = {}) {
    if (!filters.parameterId) {
        return items;
    }

    return items.filter((item) => Number(item.parameterId) === Number(filters.parameterId));
}

function createMockApi() {
    return {
        listParameterGroups: () => Promise.resolve(clone(readMockStore().parameterGroups)),
        createParameterGroup: async (payload) => saveMockParameterGroup(null, payload),
        updateParameterGroup: async (id, payload) => saveMockParameterGroup(id, payload),
        deleteParameterGroup: async (id) => deleteMockParameterGroup(id),

        listParameters: (filters = {}) => Promise.resolve(filterMockParameters(clone(readMockStore().parameters), Object.assign({ includeDeactivated: true }, filters))),
        listParametersPage: (filters = {}) => Promise.resolve(buildMockPagedResult(
            filterMockParameters(clone(readMockStore().parameters), filters).sort(compareParametersForSelector),
            filters
        )),
        createParameter: async (payload) => saveMockParameter(null, payload),
        updateParameter: async (id, payload) => saveMockParameter(id, payload),
        deleteParameter: async (id) => deleteMockParameter(id),

        listConditions: (filters = {}) => Promise.resolve(filterMockConditions(clone(readMockStore().conditions), filters).sort(sortByName)),
        listConditionsPage: (filters = {}) => Promise.resolve(buildMockPagedResult(
            filterMockConditions(clone(readMockStore().conditions), filters).sort(sortByName),
            filters
        )),
        createCondition: async (payload) => saveMockFieldDefinition("conditions", null, payload),
        updateCondition: async (id, payload) => saveMockFieldDefinition("conditions", id, payload),
        deleteCondition: async (id) => deleteMockCondition(id),

        listResultFields: () => Promise.resolve(clone(readMockStore().resultFields)),
        createResultField: async (payload) => saveMockFieldDefinition("resultFields", null, payload),
        updateResultField: async (id, payload) => saveMockFieldDefinition("resultFields", id, payload),
        deleteResultField: async (id) => deleteMockResultField(id),

        listOutcomes: () => Promise.resolve(clone(readMockStore().outcomes)),
        createOutcome: async (payload) => saveMockOutcome(null, payload),
        updateOutcome: async (id, payload) => saveMockOutcome(id, payload),
        deleteOutcome: async (id) => deleteMockOutcome(id),

        listValidationRules: () => Promise.resolve(clone(readMockStore().validationRules)),
        createValidationRule: async (payload) => saveMockValidationRule(null, payload),
        updateValidationRule: async (id, payload) => saveMockValidationRule(id, payload),
        deleteValidationRule: async (id) => deleteMockValidationRule(id),

        listRules: () => Promise.resolve(clone(readMockStore().rules)),
        createRule: async (payload) => saveMockRule(null, payload),
        updateRule: async () => { throw new Error("Regras nao podem ser alteradas. Crie uma nova versao com outra vigencia."); },
        expireRule: async (id, payload) => expireMockRule(id, payload),
        deleteRule: async (id) => deleteMockRule(id),

        listEvaluations: () => Promise.resolve(clone(readMockStore().evaluations)),
        resolveEvaluation: async (payload) => resolveMockEvaluation(payload),
        listRuleLookupAuditLogs: () => Promise.resolve([]),

        listOptionLists: () => Promise.resolve(clone(readMockStore().optionLists)),
        createOptionList: async (payload) => saveMockOptionList(null, payload),
        updateOptionList: async (id, payload) => saveMockOptionList(id, payload),
        deleteOptionList: async (id) => deleteMockOptionList(id),

        listOptionListItems: () => Promise.resolve(clone(readMockStore().optionListItems)),
        createOptionListItem: async (payload) => saveMockOptionListItem(null, payload),
        updateOptionListItem: async (id, payload) => saveMockOptionListItem(id, payload),
        deleteOptionListItem: async (id) => deleteMockOptionListItem(id),

        listDatabaseRepositories: () => Promise.resolve(clone(readMockStore().databaseRepositories)),
        createDatabaseRepository: async (payload) => saveMockSimple("databaseRepositories", null, payload),
        updateDatabaseRepository: async (id, payload) => saveMockSimple("databaseRepositories", id, payload),
        deleteDatabaseRepository: async (id) => deleteMockDatabaseRepository(id),

        listApiRepositories: () => Promise.resolve(clone(readMockStore().apiRepositories)),
        createApiRepository: async (payload) => saveMockSimple("apiRepositories", null, payload),
        updateApiRepository: async (id, payload) => saveMockSimple("apiRepositories", id, payload),
        deleteApiRepository: async (id) => deleteMockApiRepository(id),

        listDataSources: () => Promise.resolve(clone(readMockStore().dataSources)),
        createDataSource: async (payload) => saveMockDataSource(null, payload),
        updateDataSource: async (id, payload) => saveMockDataSource(id, payload),
        deleteDataSource: async (id) => deleteMockDataSource(id),

        listSystemSettings: () => Promise.resolve(clone(readMockStore().systemSettings)),
        createSystemSetting: async (payload) => saveMockSystemSetting(null, payload),
        updateSystemSetting: async (id, payload) => saveMockSystemSetting(id, payload),

        listSystemTenants: () => Promise.resolve(clone(readMockStore().systemTenants)),

        listSubscribers: () => Promise.resolve(clone(readMockStore().subscribers)),
        createSubscriber: async (payload) => saveMockSubscriber(null, payload),
        updateSubscriber: async (id, payload) => saveMockSubscriber(id, payload),
        deleteSubscriber: async (id) => deleteMockSubscriber(id),

        listSubscriberConnections: () => Promise.resolve(clone(readMockStore().subscriberConnections)),
        createSubscriberConnection: async (payload) => saveMockSubscriberConnection(null, payload),
        updateSubscriberConnection: async (id, payload) => saveMockSubscriberConnection(id, payload),
        deleteSubscriberConnection: async (id) => deleteMockSubscriberConnection(id),

        listSynchronizationPolicies: () => Promise.resolve(clone(readMockStore().synchronizationPolicies)),
        createSynchronizationPolicy: async (payload) => saveMockSynchronizationPolicy(null, payload),
        updateSynchronizationPolicy: async (id, payload) => saveMockSynchronizationPolicy(id, payload),
        deleteSynchronizationPolicy: async (id) => deleteMockSynchronizationPolicy(id),

        listSynchronizationPendings: () => Promise.resolve(clone(readMockStore().synchronizationPendings)),
        createSynchronizationPending: async (payload) => saveMockSynchronizationPending(null, payload),
        updateSynchronizationPending: async (id, payload) => saveMockSynchronizationPending(id, payload),
        deleteSynchronizationPending: async (id) => deleteMockSynchronizationPending(id),
        acceptSynchronizationPending: async (id) => updateMockSynchronizationPendingStatus(id, "accepted"),
        rejectSynchronizationPending: async (id, subscriberCode, message) => updateMockSynchronizationPendingStatus(id, "rejected", message),
        markSynchronizationPendingApplied: async (id) => updateMockSynchronizationPendingStatus(id, "applied"),
        markSynchronizationPendingError: async (id, subscriberCode, message) => updateMockSynchronizationPendingStatus(id, "error", message),
    };
}

function readMockStore() {
    try {
        const raw = window.localStorage.getItem(MOCK_STORE_STORAGE_KEY);
        if (raw) {
            const normalized = normalizeMockStore(JSON.parse(raw));
            writeMockStore(normalized);
            return normalized;
        }
    } catch (error) {
        console.warn(error);
    }

    const seed = createMockStore();
    writeMockStore(seed);
    return seed;
}

function writeMockStore(store) {
    window.localStorage.setItem(MOCK_STORE_STORAGE_KEY, JSON.stringify(store));
}

function normalizeMockStore(store) {
    const normalized = Object.assign({
        parameterGroups: [],
        parameters: [],
        optionLists: [],
        optionListItems: [],
        databaseRepositories: [],
        apiRepositories: [],
        dataSources: [],
        conditions: [],
        resultFields: [],
        outcomes: [],
        validationRules: [],
        rules: [],
        evaluations: [],
        systemSettings: [],
        systemTenants: [],
        subscribers: [],
        subscriberConnections: [],
        synchronizationPolicies: [],
        synchronizationPendings: [],
    }, store || {});

    normalized.parameterGroups = Array.isArray(normalized.parameterGroups)
        ? normalized.parameterGroups.map((item) => ({
            id: readInteger(item.id, 0),
            code: normalizeCode(item.code || item.name || "GRUPO"),
            name: trimText(item.name),
            description: trimNullableText(item.description) || "",
        })).filter((item) => item.id > 0)
        : [];

    const groupsByNormalizedName = new Map();
    normalized.parameterGroups.forEach((item) => {
        groupsByNormalizedName.set(String(item.name || "").trim().toLowerCase(), item);
    });

    normalized.parameters = Array.isArray(normalized.parameters) ? normalized.parameters.map((item) => {
        const parameter = Object.assign({}, item);
        const currentGroupId = readInteger(parameter.parameterGroupId, null);
        let resolvedGroup = normalized.parameterGroups.find((entry) => Number(entry.id) === Number(currentGroupId)) || null;
        const legacyGroupName = trimNullableText(parameter.groupName);

        if (!resolvedGroup && legacyGroupName) {
            const normalizedName = legacyGroupName.toLowerCase();
            resolvedGroup = groupsByNormalizedName.get(normalizedName) || null;
            if (!resolvedGroup) {
                resolvedGroup = {
                    id: nextId(normalized.parameterGroups),
                    code: normalizeCode(legacyGroupName),
                    name: legacyGroupName,
                    description: "",
                };
                normalized.parameterGroups.push(resolvedGroup);
                groupsByNormalizedName.set(normalizedName, resolvedGroup);
            }
        }

        parameter.parameterGroupId = resolvedGroup ? Number(resolvedGroup.id) : null;
        parameter.groupName = resolvedGroup ? resolvedGroup.name : "";
        return parameter;
    }) : [];

    syncMockParameterGroupNames(normalized);
    syncMockSubscriberTenants(normalized);
    return normalized;
}

function syncMockSubscriberTenants(store) {
    store.systemTenants = Array.isArray(store.systemTenants)
        ? store.systemTenants.map((item) => ({
            id: readInteger(item.id, 0),
            customCode: normalizeCode(item.customCode || item.code || item.name),
            name: trimText(item.name),
            description: trimNullableText(item.description) || "",
            segmentName: trimNullableText(item.segmentName) || "",
            databaseName: trimNullableText(item.databaseName) || "",
            databasePath: trimNullableText(item.databasePath) || "",
            siStatus: item.siStatus || (item.active === false ? "inactive" : "active"),
            startDate: item.startDate || null,
            endDate: item.endDate || null,
            systemTenantTemplateId: readInteger(item.systemTenantTemplateId, null),
        })).filter((item) => item.id > 0 && item.customCode)
        : [];

    store.subscribers = Array.isArray(store.subscribers) ? store.subscribers.map((item) => {
        const subscriber = Object.assign({}, item);
        let tenant = store.systemTenants.find((entry) => Number(entry.id) === Number(subscriber.systemTenantId)) || null;
        if (!tenant) {
            tenant = store.systemTenants.find((entry) => entry.customCode === normalizeCode(subscriber.code || subscriber.name)) || null;
        }
        if (!tenant) {
            tenant = {
                id: nextId(store.systemTenants),
                customCode: normalizeCode(subscriber.code || subscriber.name),
                name: trimText(subscriber.name),
                description: trimNullableText(subscriber.description) || "",
                segmentName: "",
                databaseName: "",
                databasePath: "",
                siStatus: subscriber.active === false ? "inactive" : "active",
                startDate: null,
                endDate: null,
                systemTenantTemplateId: null,
            };
            store.systemTenants.push(tenant);
        }

        subscriber.systemTenantId = tenant.id;
        subscriber.tenantCustomCode = tenant.customCode;
        subscriber.tenantName = tenant.name;
        return subscriber;
    }) : [];
}

function saveMockSystemSetting(id, payload) {
    const store = readMockStore();
    const record = {
        id: id == null ? nextId(store.systemSettings) : Number(id),
        code: normalizeCode(payload.code || payload.name),
        name: trimText(payload.name),
        value: payload.value == null ? "" : String(payload.value),
        description: trimNullableText(payload.description) || "",
        updatedAt: new Date().toISOString(),
    };

    assertUniqueByCode(store.systemSettings, record.code, "configuracao", id);
    upsertStoreRecord(store.systemSettings, record);
    writeMockStore(store);
    return clone(record);
}

function saveMockSubscriber(id, payload) {
    const store = readMockStore();
    const existing = id == null ? null : store.subscribers.find((item) => Number(item.id) === Number(id));
    const requestedTenantId = readRelationId(payload.systemTenant);
    let tenant = requestedTenantId ? store.systemTenants.find((item) => Number(item.id) === Number(requestedTenantId)) : null;
    if (!tenant) {
        const customCode = normalizeCode(payload.code || payload.name);
        tenant = store.systemTenants.find((item) => item.customCode === customCode) || {
            id: nextId(store.systemTenants),
            customCode,
            name: "",
            description: "",
            segmentName: "",
            databaseName: "",
            databasePath: "",
            siStatus: "active",
            startDate: null,
            endDate: null,
            systemTenantTemplateId: null,
        };
        tenant.name = trimText(payload.name);
        tenant.description = trimNullableText(payload.description) || "";
        tenant.siStatus = payload.active === false ? "inactive" : "active";
        upsertStoreRecord(store.systemTenants, tenant);
    }

    const record = {
        id: id == null ? nextId(store.subscribers) : Number(id),
        code: tenant.customCode,
        name: tenant.name,
        active: tenant.siStatus !== "inactive",
        description: trimNullableText(tenant.description) || "",
        systemTenantId: tenant.id,
        tenantCustomCode: tenant.customCode,
        tenantName: tenant.name,
        createdAt: existing && existing.createdAt ? existing.createdAt : new Date().toISOString(),
    };

    assertUniqueByCode(store.subscribers, record.code, "assinante", id);
    upsertStoreRecord(store.subscribers, record);
    writeMockStore(store);
    return clone(record);
}

function saveMockSubscriberConnection(id, payload) {
    const store = readMockStore();
    const subscriberId = readRelationId(payload.subscriber);
    if (!subscriberId || !store.subscribers.some((item) => Number(item.id) === Number(subscriberId))) {
        throw new Error("Selecione um assinante valido para a conexao.");
    }

    const record = {
        id: id == null ? nextId(store.subscriberConnections) : Number(id),
        subscriberId,
        code: normalizeCode(payload.code || payload.name),
        name: trimText(payload.name),
        connectionType: payload.connectionType || "database",
        host: trimNullableText(payload.host) || "",
        port: readInteger(payload.port, null),
        databaseName: trimNullableText(payload.databaseName) || "",
        schemaName: trimNullableText(payload.schemaName) || "param",
        username: trimNullableText(payload.username) || "",
        passwordSecret: trimNullableText(payload.passwordSecret) || "",
        apiBaseUrl: trimNullableText(payload.apiBaseUrl) || "",
        active: payload.active !== false,
        validFrom: payload.validFrom || new Date().toISOString(),
        validUntil: payload.validUntil || null,
    };

    assertUniqueByCode(store.subscriberConnections.filter((item) => Number(item.subscriberId) === Number(subscriberId)), record.code, "conexao do assinante", id);
    upsertStoreRecord(store.subscriberConnections, record);
    writeMockStore(store);
    return clone(record);
}

function saveMockSynchronizationPolicy(id, payload) {
    const store = readMockStore();
    const record = {
        id: id == null ? nextId(store.synchronizationPolicies) : Number(id),
        targetTable: payload.targetTable || "",
        mode: payload.mode || "independent",
        subscriberId: readRelationId(payload.subscriber),
        parameterGroupId: readRelationId(payload.parameterGroup),
        parameterType: trimNullableText(payload.parameterType) || "",
        parameterId: readRelationId(payload.parameter),
        requiresAcceptance: Boolean(payload.requiresAcceptance),
        mandatory: Boolean(payload.mandatory),
        active: payload.active !== false,
        validFrom: payload.validFrom || new Date().toISOString(),
        validUntil: payload.validUntil || null,
        description: trimNullableText(payload.description) || "",
    };

    upsertStoreRecord(store.synchronizationPolicies, record);
    writeMockStore(store);
    return clone(record);
}

function saveMockSynchronizationPending(id, payload) {
    const store = readMockStore();
    const subscriberId = readRelationId(payload.subscriber);
    if (!subscriberId || !store.subscribers.some((item) => Number(item.id) === Number(subscriberId))) {
        throw new Error("Selecione um assinante valido para a pendencia.");
    }

    const existing = id == null ? null : store.synchronizationPendings.find((item) => Number(item.id) === Number(id));
    const record = {
        id: id == null ? nextId(store.synchronizationPendings) : Number(id),
        subscriberId,
        policyId: readRelationId(payload.policy),
        parameterId: readRelationId(payload.parameter),
        structureVersionId: readRelationId(payload.structureVersion),
        ruleId: readRelationId(payload.rule),
        status: payload.status || "pending",
        operation: payload.operation || "update",
        sourceObjectType: trimText(payload.sourceObjectType),
        sourceObjectId: readInteger(payload.sourceObjectId, null),
        payload: payload.payload && typeof payload.payload === "object" ? payload.payload : {},
        payloadText: JSON.stringify(payload.payload && typeof payload.payload === "object" ? payload.payload : {}, null, 2),
        createdAt: existing && existing.createdAt ? existing.createdAt : new Date().toISOString(),
        acceptedAt: payload.acceptedAt || null,
        appliedAt: payload.appliedAt || null,
        errorMessage: trimNullableText(payload.errorMessage) || "",
    };

    upsertStoreRecord(store.synchronizationPendings, record);
    writeMockStore(store);
    return clone(record);
}

function deleteMockSubscriber(id) {
    const store = readMockStore();
    const subscriberId = Number(id);
    if (store.subscriberConnections.some((item) => Number(item.subscriberId) === subscriberId)) {
        throw new Error("Nao e possivel excluir um assinante com conexoes cadastradas.");
    }
    if (store.synchronizationPolicies.some((item) => Number(item.subscriberId) === subscriberId)) {
        throw new Error("Nao e possivel excluir um assinante com politicas de sincronizacao cadastradas.");
    }
    if (store.synchronizationPendings.some((item) => Number(item.subscriberId) === subscriberId)) {
        throw new Error("Nao e possivel excluir um assinante com pendencias de sincronizacao cadastradas.");
    }

    store.subscribers = store.subscribers.filter((item) => Number(item.id) !== subscriberId);
    writeMockStore(store);
}

function deleteMockSubscriberConnection(id) {
    const store = readMockStore();
    store.subscriberConnections = store.subscriberConnections.filter((item) => Number(item.id) !== Number(id));
    writeMockStore(store);
}

function deleteMockSynchronizationPolicy(id) {
    const store = readMockStore();
    const policyId = Number(id);
    if (store.synchronizationPendings.some((item) => Number(item.policyId) === policyId)) {
        throw new Error("Nao e possivel excluir uma politica com pendencias de sincronizacao cadastradas.");
    }

    store.synchronizationPolicies = store.synchronizationPolicies.filter((item) => Number(item.id) !== policyId);
    writeMockStore(store);
}

function deleteMockSynchronizationPending(id) {
    const store = readMockStore();
    store.synchronizationPendings = store.synchronizationPendings.filter((item) => Number(item.id) !== Number(id));
    writeMockStore(store);
}

function updateMockSynchronizationPendingStatus(id, status, message) {
    const store = readMockStore();
    const pending = store.synchronizationPendings.find((item) => Number(item.id) === Number(id));
    if (!pending) {
        throw new Error("Pendencia de sincronizacao nao encontrada.");
    }

    pending.status = status;
    if (status === "accepted") {
        pending.acceptedAt = new Date().toISOString();
    }
    if (status === "applied") {
        pending.appliedAt = new Date().toISOString();
    }
    if (status === "rejected" || status === "error") {
        pending.errorMessage = trimNullableText(message) || pending.errorMessage || "";
    }

    writeMockStore(store);
    return clone(pending);
}

function syncMockParameterGroupNames(store) {
    store.parameters = (Array.isArray(store.parameters) ? store.parameters : []).map((item) => {
        const parameterGroupId = readInteger(item.parameterGroupId, null);
        const parameterGroupName = resolveMockParameterGroupName(store, parameterGroupId);
        return Object.assign({}, item, {
            parameterGroupId,
            groupName: parameterGroupName,
        });
    });
}

function resolveMockParameterGroupName(store, parameterGroupId) {
    if (parameterGroupId == null) {
        return "";
    }

    const parameterGroup = (store.parameterGroups || []).find((item) => Number(item.id) === Number(parameterGroupId));
    return parameterGroup ? trimText(parameterGroup.name) : "";
}

function saveMockParameter(id, payload) {
    const store = readMockStore();
    const parameterGroupId = readRelationId(payload.parameterGroup);
    const parameterGroupName = resolveMockParameterGroupName(store, parameterGroupId);
    const record = {
        id: id == null ? nextId(store.parameters) : Number(id),
        code: normalizeCode(payload.code || payload.name),
        name: trimText(payload.name),
        parameterType: trimNullableText(payload.parameterType) || "",
        parameterGroupId,
        groupName: parameterGroupName,
        ruleLookupCacheEnabled: payload.ruleLookupCacheEnabled !== false,
        deactivationDate: payload.deactivationDate instanceof Date && !Number.isNaN(payload.deactivationDate.getTime())
            ? kendo.toString(payload.deactivationDate, "yyyy-MM-dd")
            : (trimNullableText(payload.deactivationDate) || null),
        description: trimNullableText(payload.description) || "",
    };

    assertUniqueByCode(store.parameters, record.code, "parametro", id);
    upsertStoreRecord(store.parameters, record);
    writeMockStore(store);
    return clone(record);
}

function saveMockParameterGroup(id, payload) {
    const store = readMockStore();
    const record = {
        id: id == null ? nextId(store.parameterGroups) : Number(id),
        code: normalizeCode(payload.code || payload.name),
        name: trimText(payload.name),
        description: trimNullableText(payload.description) || "",
    };

    assertUniqueByCode(store.parameterGroups, record.code, "grupo de parametros", id);
    upsertStoreRecord(store.parameterGroups, record);
    syncMockParameterGroupNames(store);
    writeMockStore(store);
    return clone(record);
}

function saveMockFieldDefinition(collectionName, id, payload) {
    const store = readMockStore();
    const parameterId = readRelationId(payload.parameter);
    const fieldType = payload.fieldType || "text";
    const referencedParameterId = readRelationId(payload.referencedParameter);
    const dependsOnConditionId = readRelationId(payload.dependsOnCondition);
    const sourceType = collectionName === "conditions" && fieldType === "option"
        ? "list"
        : (fieldType === "parameter" ? "manual" : (payload.sourceType || "manual"));

    if (collectionName === "resultFields" && fieldType === "parameter") {
        throw new Error("Campo de resultado nao pode usar o tipo parametro.");
    }

    if (collectionName === "conditions" && fieldType === "parameter") {
        if (!referencedParameterId || !store.parameters.some((item) => Number(item.id) === Number(referencedParameterId))) {
            throw new Error("Selecione o parametro que sera referenciado por esta condicao.");
        }
    }

    if (collectionName === "conditions" && fieldType === "option") {
        const optionListId = readRelationId(payload.optionList);
        if (!optionListId || !store.optionLists.some((item) => Number(item.id) === Number(optionListId))) {
            throw new Error("Selecione a lista reutilizavel do campo.");
        }
    }

    const record = {
        id: id == null ? nextId(store[collectionName]) : Number(id),
        parameterId,
        code: normalizeCode(payload.code || payload.name),
        name: trimText(payload.name),
        fieldType,
        sourceType,
        optionListId: fieldType === "parameter" ? null : (sourceType === "list" ? readRelationId(payload.optionList) : null),
        dataSourceId: fieldType === "parameter" ? null : (sourceType === "data_source" ? readRelationId(payload.dataSource) : null),
        referencedParameterId: collectionName === "conditions" && fieldType === "parameter" ? referencedParameterId : null,
        dependsOnConditionId: collectionName === "conditions" ? dependsOnConditionId : null,
        required: Boolean(payload.required),
        weight: collectionName === "conditions" ? readInteger(payload.weight, 0) : 0,
        multipleValues: fieldType === "option" && (collectionName === "resultFields" || collectionName === "conditions") ? Boolean(payload.multipleValues) : false,
        options: fieldType === "option" && sourceType === "manual" && Array.isArray(payload.options) ? payload.options : [],
        description: trimNullableText(payload.description) || "",
    };

    assertUniqueByCode(store[collectionName].filter((item) => Number(item.parameterId) === Number(parameterId)), record.code, collectionName === "conditions" ? "condicao" : "campo de resultado", id);
    upsertStoreRecord(store[collectionName], record);
    writeMockStore(store);
    return clone(record);
}

function saveMockOutcome(id, payload) {
    const store = readMockStore();
    const parameterId = readRelationId(payload.parameter);
    const record = {
        id: id == null ? nextId(store.outcomes) : Number(id),
        parameterId,
        code: normalizeCode(payload.code || payload.name),
        name: trimText(payload.name),
        description: trimNullableText(payload.description) || "",
        resultValues: Array.isArray(payload.resultValues) ? payload.resultValues.map((item) => ({ resultFieldId: Number(item.resultFieldId), value: item.value })) : [],
    };

    assertUniqueByCode(store.outcomes.filter((item) => Number(item.parameterId) === Number(parameterId)), record.code, "combinacao", id);
    upsertStoreRecord(store.outcomes, record);
    writeMockStore(store);
    return clone(record);
}

function saveMockValidationRule(id, payload) {
    const store = readMockStore();
    const parameterId = readRelationId(payload.parameter);
    const targetType = payload.targetType || "condition";
    const targetFieldId = targetType === "result"
        ? readRelationId(payload.targetResultField)
        : readRelationId(payload.targetCondition);

    if (!parameterId) {
        throw new Error("Selecione um parametro valido para a validacao.");
    }
    if (!targetFieldId) {
        throw new Error("Selecione o campo alvo da validacao.");
    }

    const record = {
        id: id == null ? nextId(store.validationRules) : Number(id),
        parameterId,
        code: normalizeCode(payload.code || payload.name),
        name: trimText(payload.name),
        active: payload.active !== false,
        message: trimNullableText(payload.message) || "",
        description: trimNullableText(payload.description) || "",
        criteria: Array.isArray(payload.criteria) ? payload.criteria : [],
        targetType,
        targetFieldId,
        allowedValues: Array.isArray(payload.allowedValues) ? payload.allowedValues : [],
    };

    assertUniqueByCode(store.validationRules.filter((item) => Number(item.parameterId) === Number(parameterId)), record.code, "validacao", id);
    upsertStoreRecord(store.validationRules, record);
    writeMockStore(store);
    return clone(record);
}

function saveMockOptionList(id, payload) {
    const store = readMockStore();
    const record = {
        id: id == null ? nextId(store.optionLists) : Number(id),
        code: normalizeCode(payload.code || payload.name),
        name: trimText(payload.name),
        description: trimNullableText(payload.description) || "",
    };

    assertUniqueByCode(store.optionLists, record.code, "lista", id);
    upsertStoreRecord(store.optionLists, record);
    writeMockStore(store);
    return clone(record);
}

function deleteMockOptionList(id) {
    const store = readMockStore();
    const usedByCondition = store.conditions.some((item) => Number(item.optionListId) === Number(id));
    if (usedByCondition) {
        throw new Error("Nao e possivel excluir uma lista reutilizavel associada a condicoes.");
    }

    const usedByResultField = store.resultFields.some((item) => Number(item.optionListId) === Number(id));
    if (usedByResultField) {
        throw new Error("Nao e possivel excluir uma lista reutilizavel associada a campos de resultado.");
    }

    store.optionLists = store.optionLists.filter((item) => Number(item.id) !== Number(id));
    store.optionListItems = store.optionListItems.filter((item) => Number(item.optionListId) !== Number(id));
    writeMockStore(store);
}

function saveMockRule(id, payload) {
    const store = readMockStore();
    if (id != null) {
        throw new Error("Regras nao podem ser alteradas. Crie uma nova versao com outra vigencia.");
    }

    const parameterId = readRelationId(payload.parameter);
    const outcomeId = readRelationId(payload.outcome);
    const outcome = store.outcomes.find((item) => Number(item.id) === Number(outcomeId) && Number(item.parameterId) === Number(parameterId));
    if (!outcome) {
        throw new Error("A regra precisa apontar uma combinacao existente dentro do parametro.");
    }

    const validFrom = payload.validFrom ? new Date(payload.validFrom) : null;
    const validUntil = payload.validUntil ? new Date(payload.validUntil) : null;
    if (!validFrom || Number.isNaN(validFrom.getTime())) {
        throw new Error("Informe a data e hora de vigencia inicial da regra.");
    }
    if (validUntil && Number.isNaN(validUntil.getTime())) {
        throw new Error("Informe uma data e hora de vigencia final valida.");
    }
    if (validUntil && validUntil < validFrom) {
        throw new Error("A data e hora de vigencia final nao pode ser menor que a vigencia inicial.");
    }

    const clauses = Array.isArray(payload.clauses) ? payload.clauses.map((item) => ({ conditionId: Number(item.conditionId), operator: item.operator || "equals", comparisonValue: item.comparisonValue })) : [];
    const parameterConditions = store.conditions.filter((item) => Number(item.parameterId) === Number(parameterId));
    if (!clauses.length && parameterConditions.length) {
        throw new Error("Cadastre ao menos uma condicao dentro da regra.");
    }

    clauses.forEach((clause, index) => {
        const condition = store.conditions.find((item) => Number(item.id) === Number(clause.conditionId) && Number(item.parameterId) === Number(parameterId));
        if (!condition) {
            throw new Error("A clausula " + (index + 1) + " referencia uma condicao inexistente no parametro selecionado.");
        }

        if (condition.fieldType === "parameter") {
            const referencedRuleId = readInteger(clause.comparisonValue, null);
            const isValidReferencedRule = referencedRuleId != null
                && store.rules.some((item) => Number(item.id) === Number(referencedRuleId) && Number(item.parameterId) === Number(condition.referencedParameterId));
            if (!isValidReferencedRule) {
                throw new Error('A clausula ' + (index + 1) + ' precisa apontar uma regra valida do parametro referenciado na condicao "' + condition.name + '".');
            }
        }
    });

    const prioritySnapshot = buildRulePrioritySnapshot(
        clauses,
        payload.priority,
        parameterConditions
    );

    const record = {
        id: id == null ? nextId(store.rules) : Number(id),
        parameterId,
        name: trimText(payload.name),
        description: trimNullableText(payload.description) || "",
        priority: prioritySnapshot.informed,
        calculatedPriority: prioritySnapshot.calculated,
        consideredPriority: prioritySnapshot.considered,
        specificConditionCount: prioritySnapshot.specificConditionCount,
        active: Boolean(payload.active),
        validFrom: validFrom.toISOString(),
        validUntil: validUntil ? validUntil.toISOString() : null,
        outcomeId,
        clauses,
    };

    upsertStoreRecord(store.rules, record);
    writeMockStore(store);
    return clone(record);
}

function expireMockRule(id, payload) {
    const store = readMockStore();
    const rule = store.rules.find((item) => Number(item.id) === Number(id));
    if (!rule) {
        throw new Error("A regra informada nao foi encontrada.");
    }

    if (rule.validUntil) {
        throw new Error("Esta regra ja possui vigencia final definida.");
    }

    const validUntil = payload && payload.validUntil ? new Date(payload.validUntil) : null;
    if (!validUntil || Number.isNaN(validUntil.getTime())) {
        throw new Error("Informe a data e hora de vigencia final da regra.");
    }

    const now = new Date();
    if (validUntil < now) {
        throw new Error("A vigencia final da regra nao pode ser informada no passado.");
    }

    const validFrom = rule.validFrom ? new Date(rule.validFrom) : null;
    if (validFrom && !Number.isNaN(validFrom.getTime()) && validUntil < validFrom) {
        throw new Error("A data e hora de vigencia final nao pode ser menor que a vigencia inicial.");
    }

    rule.validUntil = validUntil.toISOString();
    writeMockStore(store);
    return clone(rule);
}

function saveMockSimple(collectionName, id, payload) {
    const store = readMockStore();
    const record = Object.assign({}, payload, {
        id: id == null ? nextId(store[collectionName]) : Number(id),
        code: normalizeCode(payload.code || payload.name),
        name: trimText(payload.name),
        description: trimNullableText(payload.description) || "",
    });

    if (collectionName === "databaseRepositories") {
        record.port = record.port == null || record.port === "" ? null : Number(record.port);
    }
    if (collectionName === "apiRepositories") {
        record.headers = Array.isArray(record.headers) ? record.headers : [];
    }

    assertUniqueByCode(store[collectionName], record.code, getMockCollectionLabel(collectionName), id);
    upsertStoreRecord(store[collectionName], record);
    writeMockStore(store);
    return clone(record);
}

function saveMockOptionListItem(id, payload) {
    const store = readMockStore();
    const optionListId = readRelationId(payload.optionList);
    const record = {
        id: id == null ? nextId(store.optionListItems) : Number(id),
        optionListId,
        code: normalizeCode(payload.code || payload.label),
        label: trimText(payload.label),
        value: trimText(payload.value),
        parentValue: trimNullableText(payload.parentValue) || "",
        sortOrder: Number(payload.sortOrder || 0),
        active: Boolean(payload.active),
    };

    assertUniqueByCode(store.optionListItems.filter((item) => Number(item.optionListId) === Number(optionListId)), record.code, "item da lista", id);
    upsertStoreRecord(store.optionListItems, record);
    writeMockStore(store);
    return clone(record);
}

function saveMockDataSource(id, payload) {
    const store = readMockStore();
    const databaseRepositoryId = readRelationId(payload.databaseRepository);
    const apiRepositoryId = readRelationId(payload.apiRepository);

    if (databaseRepositoryId && !store.databaseRepositories.some((item) => Number(item.id) === Number(databaseRepositoryId))) {
        throw new Error("Selecione um repositorio BD valido para a fonte de dados.");
    }
    if (apiRepositoryId && !store.apiRepositories.some((item) => Number(item.id) === Number(apiRepositoryId))) {
        throw new Error("Selecione um repositorio API valido para a fonte de dados.");
    }

    const record = {
        id: id == null ? nextId(store.dataSources) : Number(id),
        code: normalizeCode(payload.code || payload.name),
        name: trimText(payload.name),
        description: trimNullableText(payload.description) || "",
        repositoryType: databaseRepositoryId ? "db" : "api",
        databaseRepositoryId,
        apiRepositoryId,
        sqlQuery: trimNullableText(payload.sqlQuery) || "",
        rootTag: trimNullableText(payload.rootTag) || "",
        labelTag: trimNullableText(payload.labelTag) || "",
        valueTag: trimNullableText(payload.valueTag) || "",
        extraTags: Array.isArray(payload.extraTags) ? payload.extraTags : [],
    };

    assertUniqueByCode(store.dataSources, record.code, "fonte de dados", id);
    upsertStoreRecord(store.dataSources, record);
    writeMockStore(store);
    return clone(record);
}

function deleteMockDatabaseRepository(id) {
    const store = readMockStore();
    if (store.dataSources.some((item) => Number(item.databaseRepositoryId) === Number(id))) {
        throw new Error("Nao e possivel excluir um repositorio BD associado a fontes de dados.");
    }

    store.databaseRepositories = store.databaseRepositories.filter((item) => Number(item.id) !== Number(id));
    writeMockStore(store);
}

function deleteMockApiRepository(id) {
    const store = readMockStore();
    if (store.dataSources.some((item) => Number(item.apiRepositoryId) === Number(id))) {
        throw new Error("Nao e possivel excluir um repositorio API associado a fontes de dados.");
    }

    store.apiRepositories = store.apiRepositories.filter((item) => Number(item.id) !== Number(id));
    writeMockStore(store);
}

function deleteMockDataSource(id) {
    const store = readMockStore();
    if (store.conditions.some((item) => Number(item.dataSourceId) === Number(id))) {
        throw new Error("Nao e possivel excluir uma fonte de dados associada a condicoes.");
    }
    if (store.resultFields.some((item) => Number(item.dataSourceId) === Number(id))) {
        throw new Error("Nao e possivel excluir uma fonte de dados associada a campos de resultado.");
    }

    store.dataSources = store.dataSources.filter((item) => Number(item.id) !== Number(id));
    writeMockStore(store);
}

function deleteMockParameterGroup(id) {
    const store = readMockStore();
    if (store.parameters.some((item) => Number(item.parameterGroupId) === Number(id))) {
        throw new Error("Nao e possivel excluir um grupo de parametros associado a parametros.");
    }

    store.parameterGroups = store.parameterGroups.filter((item) => Number(item.id) !== Number(id));
    writeMockStore(store);
}

function deleteMockParameter(id) {
    const store = readMockStore();
    const parameterId = Number(id);
    if (store.conditions.some((item) => Number(item.parameterId) === parameterId)) {
        throw new Error("Nao e possivel excluir um parametro associado a condicoes.");
    }
    if (store.resultFields.some((item) => Number(item.parameterId) === parameterId)) {
        throw new Error("Nao e possivel excluir um parametro associado a campos de resultado.");
    }
    if (store.outcomes.some((item) => Number(item.parameterId) === parameterId)) {
        throw new Error("Nao e possivel excluir um parametro associado a combinacoes de resultados.");
    }
    if ((store.validationRules || []).some((item) => Number(item.parameterId) === parameterId)) {
        throw new Error("Nao e possivel excluir um parametro associado a validacoes cruzadas.");
    }
    if (store.rules.some((item) => Number(item.parameterId) === parameterId)) {
        throw new Error("Nao e possivel excluir um parametro associado a regras.");
    }
    if (store.evaluations.some((item) => Number(item.parameterId) === parameterId)) {
        throw new Error("Nao e possivel excluir um parametro associado ao historico de avaliacoes.");
    }

    store.parameters = store.parameters.filter((item) => Number(item.id) !== parameterId);
    writeMockStore(store);
}

function deleteMockCondition(id) {
    const store = readMockStore();
    const inUse = store.rules.some((rule) => (rule.clauses || []).some((clause) => Number(clause.conditionId) === Number(id)));
    if (inUse) {
        throw new Error("Nao e possivel excluir uma condicao que ja esta em uso em regras.");
    }
    const usedByValidation = (store.validationRules || []).some((rule) =>
        (rule.targetType === "condition" && Number(rule.targetFieldId) === Number(id))
        || (rule.criteria || []).some((criterion) => criterion.sourceType === "condition" && Number(criterion.sourceId) === Number(id))
    );
    if (usedByValidation) {
        throw new Error("Nao e possivel excluir uma condicao associada a validacoes cruzadas.");
    }

    store.conditions = store.conditions.filter((item) => Number(item.id) !== Number(id));
    writeMockStore(store);
}

function deleteMockResultField(id) {
    const store = readMockStore();
    const inUse = store.outcomes.some((outcome) => (outcome.resultValues || []).some((entry) => Number(entry.resultFieldId) === Number(id)));
    if (inUse) {
        throw new Error("Nao e possivel excluir um campo de resultado associado a combinacoes de resultados.");
    }
    const usedByValidation = (store.validationRules || []).some((rule) =>
        (rule.targetType === "result" && Number(rule.targetFieldId) === Number(id))
        || (rule.criteria || []).some((criterion) => criterion.sourceType === "result" && Number(criterion.sourceId) === Number(id))
    );
    if (usedByValidation) {
        throw new Error("Nao e possivel excluir um campo de resultado associado a validacoes cruzadas.");
    }

    store.resultFields = store.resultFields.filter((item) => Number(item.id) !== Number(id));
    writeMockStore(store);
}

function deleteMockOutcome(id) {
    const store = readMockStore();
    if (store.rules.some((rule) => Number(rule.outcomeId) === Number(id))) {
        throw new Error("Nao e possivel excluir uma combinacao de resultados associada a regras.");
    }
    if (store.evaluations.some((evaluation) => Number(evaluation.matchedOutcomeId) === Number(id))) {
        throw new Error("Nao e possivel excluir uma combinacao de resultados associada ao historico de avaliacoes.");
    }

    store.outcomes = store.outcomes.filter((item) => Number(item.id) !== Number(id));
    writeMockStore(store);
}

function deleteMockValidationRule(id) {
    const store = readMockStore();
    store.validationRules = store.validationRules.filter((item) => Number(item.id) !== Number(id));
    writeMockStore(store);
}

function deleteMockRule(id) {
    const store = readMockStore();
    if (store.evaluations.some((item) => Number(item.matchedRuleId) === Number(id))) {
        throw new Error("Nao e possivel excluir uma regra associada ao historico de avaliacoes.");
    }
    store.rules = store.rules.filter((item) => Number(item.id) !== Number(id));
    writeMockStore(store);
}

function deleteMockOptionListItem(id) {
    const store = readMockStore();
    const item = store.optionListItems.find((entry) => Number(entry.id) === Number(id));
    if (!item) {
        return;
    }

    const value = String(item.value || "");
    const conditionIds = store.conditions
        .filter((condition) => Number(condition.optionListId) === Number(item.optionListId))
        .map((condition) => Number(condition.id));
    const resultFieldIds = store.resultFields
        .filter((resultField) => Number(resultField.optionListId) === Number(item.optionListId))
        .map((resultField) => Number(resultField.id));

    if (store.rules.some((rule) => (rule.clauses || []).some((clause) => conditionIds.includes(Number(clause.conditionId)) && mockValueContains(clause.comparisonValue, value)))) {
        throw new Error("Nao e possivel excluir um item de lista utilizado em regras.");
    }

    if (store.outcomes.some((outcome) => (outcome.resultValues || []).some((entry) => resultFieldIds.includes(Number(entry.resultFieldId)) && mockValueContains(entry.value, value)))) {
        throw new Error("Nao e possivel excluir um item de lista utilizado em combinacoes de resultados.");
    }

    if ((store.validationRules || []).some((rule) => mockValidationRuleUsesListItem(rule, conditionIds, resultFieldIds, value))) {
        throw new Error("Nao e possivel excluir um item de lista utilizado em validacoes cruzadas.");
    }

    if ((store.evaluations || []).some((evaluation) => mockEvaluationUsesListItem(evaluation, conditionIds, resultFieldIds, value))) {
        throw new Error("Nao e possivel excluir um item de lista utilizado no historico de avaliacoes.");
    }

    store.optionListItems = store.optionListItems.filter((entry) => Number(entry.id) !== Number(id));
    writeMockStore(store);
}

function mockValidationRuleUsesListItem(rule, conditionIds, resultFieldIds, value) {
    if (rule.targetType === "condition" && conditionIds.includes(Number(rule.targetFieldId)) && mockValueContains(rule.allowedValues, value)) {
        return true;
    }

    if (rule.targetType === "result" && resultFieldIds.includes(Number(rule.targetFieldId)) && mockValueContains(rule.allowedValues, value)) {
        return true;
    }

    return (rule.criteria || []).some((criterion) => {
        if (criterion.sourceType === "condition" && conditionIds.includes(Number(criterion.sourceId))) {
            return mockValueContains(criterion.value, value);
        }

        if (criterion.sourceType === "result" && resultFieldIds.includes(Number(criterion.sourceId))) {
            return mockValueContains(criterion.value, value);
        }

        return false;
    });
}

function mockEvaluationUsesListItem(evaluation, conditionIds, resultFieldIds, value) {
    return (evaluation.inputValues || []).some((entry) => conditionIds.includes(Number(entry.conditionId)) && mockValueContains(entry.value, value))
        || (evaluation.outputValues || []).some((entry) => resultFieldIds.includes(Number(entry.resultFieldId)) && mockValueContains(entry.value, value));
}

function mockValueContains(actual, expected) {
    if (Array.isArray(actual)) {
        return actual.some((item) => mockValueContains(item, expected));
    }

    return String(actual == null ? "" : actual).trim() === String(expected);
}

function resolveMockEvaluation(payload) {
    const store = readMockStore();
    const evaluation = resolveWithCurrentStore(store, payload.parameterId, payload.values || []);
    evaluation.id = nextId(store.evaluations);
    store.evaluations.push(evaluation);
    writeMockStore(store);
    return clone(evaluation);
}

function createMockStore() {
    return {
        parameterGroups: [
            { id: 1, code: "TRIBUTOS", name: "Tributos", description: "Grupo padrao do modo mock." },
        ],
        parameters: [
            { id: 1, code: "TRIBUTO_PADRAO", name: "Tributo padrao", parameterType: "fiscal", parameterGroupId: 1, groupName: "Tributos", ruleLookupCacheEnabled: true, deactivationDate: null, description: "Exemplo local para explorar a interface." },
        ],
        optionLists: [
            { id: 1, code: "PERFIL", name: "Perfil fiscal", description: "Lista global de perfis para simulacao." },
        ],
        optionListItems: [
            { id: 1, optionListId: 1, code: "BASICO", label: "Basico", value: "basico", parentValue: "", sortOrder: 10, active: true },
            { id: 2, optionListId: 1, code: "PREMIUM", label: "Premium", value: "premium", parentValue: "", sortOrder: 20, active: true },
        ],
        databaseRepositories: [],
        apiRepositories: [],
        dataSources: [],
        conditions: [
            { id: 1, parameterId: 1, code: "IDADE", name: "Idade", fieldType: "number", sourceType: "manual", optionListId: null, dataSourceId: null, referencedParameterId: null, dependsOnConditionId: null, required: true, multipleValues: false, weight: 25, options: [], description: "Idade do contribuinte." },
            { id: 2, parameterId: 1, code: "PERFIL", name: "Perfil", fieldType: "option", sourceType: "list", optionListId: 1, dataSourceId: null, referencedParameterId: null, dependsOnConditionId: null, required: false, multipleValues: true, weight: 40, options: [], description: "Perfil cadastrado." },
        ],
        resultFields: [
            { id: 1, parameterId: 1, code: "ALIQUOTA", name: "Aliquota", fieldType: "number", sourceType: "manual", optionListId: null, dataSourceId: null, referencedParameterId: null, required: true, multipleValues: false, options: [], description: "Percentual de imposto." },
            { id: 2, parameterId: 1, code: "APROVEITAMENTO", name: "Aproveitamento", fieldType: "number", sourceType: "manual", optionListId: null, dataSourceId: null, referencedParameterId: null, required: false, multipleValues: false, options: [], description: "Percentual de aproveitamento da base." },
        ],
        outcomes: [
            { id: 1, parameterId: 1, code: "ADULTO_PADRAO", name: "Adulto padrao", description: "Combinacao para maiores de idade.", resultValues: [{ resultFieldId: 1, value: 18 }, { resultFieldId: 2, value: 65 }] },
        ],
        validationRules: [],
        rules: [
            { id: 1, parameterId: 1, name: "Maior de idade", description: "Aplica a combinacao padrao.", priority: null, calculatedPriority: 25, consideredPriority: 25, specificConditionCount: 1, active: true, validFrom: "2026-01-01T00:00:00.000Z", validUntil: null, outcomeId: 1, clauses: [{ conditionId: 1, operator: "greater_or_equal", comparisonValue: 18 }] },
        ],
        evaluations: [],
        systemSettings: [
            { id: 1, code: RULE_LOOKUP_CACHE_SETTING_CODE, name: "Cache global de busca de regras", value: "true", description: "Controla globalmente o uso do cache de busca de regras.", updatedAt: "2026-01-01T00:00:00.000Z" },
            { id: 2, code: TENANT_SOURCE_MODE_SETTING_CODE, name: "Origem dos tenants", value: "local", description: "Define a origem usada pelo combo de tenants: local, fiscal_db ou api.", updatedAt: "2026-01-01T00:00:00.000Z" },
            { id: 3, code: TENANT_API_LIST_URL_SETTING_CODE, name: "URL da API para listar tenants", value: "", description: "URL usada para listar tenants quando TENANT_SOURCE_MODE=api.", updatedAt: "2026-01-01T00:00:00.000Z" },
            { id: 4, code: TENANT_API_FIND_URL_SETTING_CODE, name: "URL da API para buscar tenant", value: "", description: "URL opcional usada para buscar tenant por codigo. Use {customCode}.", updatedAt: "2026-01-01T00:00:00.000Z" },
            { id: 5, code: TENANT_API_HEADERS_SETTING_CODE, name: "Cabecalhos da API de tenants", value: "", description: "JSON objeto com cabecalhos HTTP opcionais para a API de tenants.", updatedAt: "2026-01-01T00:00:00.000Z" },
        ],
        systemTenants: [
            { id: 1, customCode: "CLIENTE_001", name: "Cliente 001", description: "Tenant de exemplo.", segmentName: "Fiscal", databaseName: "cliente_001", databasePath: "", siStatus: "active", startDate: "2026-01-01", endDate: null, systemTenantTemplateId: null },
        ],
        subscribers: [
            { id: 1, code: "CLIENTE_001", name: "Cliente 001", active: true, description: "Assinante de exemplo.", systemTenantId: 1, tenantCustomCode: "CLIENTE_001", tenantName: "Cliente 001", createdAt: "2026-01-01T00:00:00.000Z" },
        ],
        subscriberConnections: [
            { id: 1, subscriberId: 1, code: "API_PRINCIPAL", name: "API principal", connectionType: "api", host: "", port: null, databaseName: "", schemaName: "param", username: "", passwordSecret: "", apiBaseUrl: "https://cliente.example.com/api", active: true, validFrom: "2026-01-01T00:00:00.000Z", validUntil: null },
        ],
        synchronizationPolicies: [
            { id: 1, targetTable: "decision_rule", mode: "acceptance", subscriberId: 1, parameterGroupId: 1, parameterType: "fiscal", parameterId: 1, requiresAcceptance: true, mandatory: false, active: true, validFrom: "2026-01-01T00:00:00.000Z", validUntil: null, description: "Politica de exemplo para regras fiscais." },
        ],
        synchronizationPendings: [
            { id: 1, subscriberId: 1, policyId: 1, parameterId: 1, structureVersionId: null, ruleId: 1, status: "awaiting_acceptance", operation: "update", sourceObjectType: "decision_rule", sourceObjectId: 1, payload: { name: "Maior de idade" }, payloadText: "{\n  \"name\": \"Maior de idade\"\n}", createdAt: "2026-01-02T00:00:00.000Z", acceptedAt: null, appliedAt: null, errorMessage: "" },
        ],
    };
}

function resolveWithCurrentStore(store, parameterId, values) {
    const conditions = store.conditions.filter((item) => Number(item.parameterId) === Number(parameterId));
    const resultFields = store.resultFields.filter((item) => Number(item.parameterId) === Number(parameterId));
    const outcomes = store.outcomes.filter((item) => Number(item.parameterId) === Number(parameterId));
    const now = new Date();
    const rules = store.rules
        .filter((item) => Number(item.parameterId) === Number(parameterId) && item.active && isRuleEffectiveAt(item, now))
        .sort(compareRulesByPriority);
    const conditionsById = new Map(conditions.map((item) => [Number(item.id), item]));
    const resultFieldsById = new Map(resultFields.map((item) => [Number(item.id), item]));
    const outcomesById = new Map(outcomes.map((item) => [Number(item.id), item]));

    const normalizedValues = values.map((entry) => {
        const condition = conditionsById.get(Number(entry.conditionId));
        if (!condition) {
            throw new Error("Uma das condicoes informadas nao existe dentro do parametro selecionado.");
        }

        const normalizedValue = normalizeInputValueByType(condition.fieldType, entry.value);
        if (condition.fieldType === "parameter") {
            const isValidReferencedRule = normalizedValue != null
                && store.rules.some((item) => Number(item.id) === Number(normalizedValue) && Number(item.parameterId) === Number(condition.referencedParameterId));
            if (!isValidReferencedRule) {
                throw new Error('O valor informado para a condicao "' + condition.name + '" precisa referenciar uma regra valida do parametro "' + (resolveParameterName(condition.referencedParameterId) || "referenciado") + '".');
            }
        }

        return {
            conditionId: Number(entry.conditionId),
            conditionName: condition.name,
            value: normalizedValue,
        };
    });

    const valuesByConditionId = new Map(normalizedValues.map((item) => [Number(item.conditionId), item.value]));
    const missingRequired = conditions.find((item) => item.required && (!valuesByConditionId.has(Number(item.id)) || isEmptyEvaluationValue(valuesByConditionId.get(Number(item.id)), item.fieldType)));
    if (missingRequired) {
        throw new Error('A condicao obrigatoria "' + missingRequired.name + '" nao foi informada.');
    }

    assertMockDependentConditionValues(store, conditions, valuesByConditionId);
    assertMockCrossFieldValidation(store, Number(parameterId), conditionsById, resultFieldsById, valuesByConditionId, []);

    for (const rule of rules) {
        const matchedConditionIds = new Set();
        const matches = (rule.clauses || []).every((clause) => {
            const condition = conditionsById.get(Number(clause.conditionId));
            const matched = condition ? compareValues(condition.fieldType, valuesByConditionId.get(Number(clause.conditionId)), clause.operator, clause.comparisonValue) : false;
            if (matched) {
                matchedConditionIds.add(Number(clause.conditionId));
            }

            return matched;
        });

        if (!matches || matchedConditionIds.size !== resolveRuleSpecificConditionCount(rule)) {
            continue;
        }

        const outcome = outcomesById.get(Number(rule.outcomeId));
        const outputValues = outcome && Array.isArray(outcome.resultValues)
            ? outcome.resultValues.map((entry) => {
                const resultField = resultFieldsById.get(Number(entry.resultFieldId));
                return resultField ? {
                    resultFieldId: Number(resultField.id),
                    resultFieldName: resultField.name,
                    resultFieldCode: resultField.code,
                    value: normalizeInputValueByType(resultField.fieldType, entry.value),
                } : null;
            }).filter(Boolean)
            : [];

        assertMockCrossFieldValidation(store, Number(parameterId), conditionsById, resultFieldsById, valuesByConditionId, outputValues);

        return {
            id: 0,
            parameterId: Number(parameterId),
            matched: true,
            matchedAt: new Date().toISOString(),
            matchedRuleId: Number(rule.id),
            matchedRuleName: rule.name,
            matchedOutcomeId: outcome ? Number(outcome.id) : null,
            matchedOutcomeName: outcome ? outcome.name : null,
            matchedOutcomeCode: outcome ? outcome.code : null,
            message: 'A regra "' + rule.name + '" foi satisfeita e apontou a combinacao de resultados "' + (outcome ? outcome.name : "sem nome") + '".',
            inputValues: normalizedValues,
            outputValues,
        };
    }

    return {
        id: 0,
        parameterId: Number(parameterId),
        matched: false,
        matchedAt: new Date().toISOString(),
        matchedRuleId: null,
        matchedRuleName: null,
        matchedOutcomeId: null,
        matchedOutcomeName: null,
        matchedOutcomeCode: null,
        message: "Nenhuma regra ativa correspondeu aos valores informados.",
        inputValues: normalizedValues,
        outputValues: [],
    };
}

function assertMockDependentConditionValues(store, conditions, valuesByConditionId) {
    conditions.forEach((condition) => {
        const parentConditionId = Number(condition.dependsOnConditionId || 0);
        if (!parentConditionId) {
            return;
        }

        const actualValue = valuesByConditionId.get(Number(condition.id));
        if (isEmptyEvaluationValue(actualValue, condition.fieldType)) {
            return;
        }

        const parentCondition = conditions.find((item) => Number(item.id) === parentConditionId);
        const parentValue = valuesByConditionId.get(parentConditionId);
        if (!parentCondition || isEmptyEvaluationValue(parentValue, parentCondition.fieldType)) {
            throw new Error('A condicao "' + condition.name + '" depende da condicao "' + (parentCondition ? parentCondition.name : "dependente") + '". Informe primeiro o valor da condicao dependente.');
        }

        const actualValues = Array.isArray(actualValue) ? actualValue : [actualValue];
        const parentValues = (Array.isArray(parentValue) ? parentValue : [parentValue]).map((item) => String(item).trim());
        const items = store.optionListItems.filter((item) => Number(item.optionListId) === Number(condition.optionListId) && item.active);
        const isValid = actualValues.every((value) => {
            const item = items.find((candidate) => String(candidate.value) === String(value));
            return item && item.parentValue && parentValues.includes(String(item.parentValue).trim());
        });

        if (!isValid) {
            throw new Error('O valor informado para a condicao "' + condition.name + '" nao pertence ao valor informado em "' + parentCondition.name + '".');
        }
    });
}

function assertMockCrossFieldValidation(store, parameterId, conditionsById, resultFieldsById, valuesByConditionId, outputValues) {
    const resultValuesById = new Map((outputValues || []).map((item) => [Number(item.resultFieldId), item.value]));
    const rules = (store.validationRules || []).filter((item) => Number(item.parameterId) === Number(parameterId) && item.active !== false);

    rules.forEach((rule) => {
        const matches = (rule.criteria || []).every((criterion) => {
            const field = criterion.sourceType === "result"
                ? resultFieldsById.get(Number(criterion.sourceId))
                : conditionsById.get(Number(criterion.sourceId));
            const actual = criterion.sourceType === "result"
                ? resultValuesById.get(Number(criterion.sourceId))
                : valuesByConditionId.get(Number(criterion.sourceId));

            return field && !isEmptyEvaluationValue(actual, field.fieldType) && compareValues(field.fieldType, actual, criterion.operator || "equals", criterion.value);
        });

        if (!matches) {
            return;
        }

        const targetField = rule.targetType === "result"
            ? resultFieldsById.get(Number(rule.targetFieldId))
            : conditionsById.get(Number(rule.targetFieldId));
        const targetValue = rule.targetType === "result"
            ? resultValuesById.get(Number(rule.targetFieldId))
            : valuesByConditionId.get(Number(rule.targetFieldId));

        if (!targetField || isEmptyEvaluationValue(targetValue, targetField.fieldType)) {
            return;
        }

        const allowedValues = (rule.allowedValues || []).map((item) => normalizeInputValueByType(targetField.fieldType, item));
        const targetValues = Array.isArray(targetValue) ? targetValue : [targetValue];
        const isAllowed = targetValues.every((item) => allowedValues.includes(item));
        if (!isAllowed) {
            throw new Error(rule.message || 'O valor informado para "' + targetField.name + '" nao e permitido pela validacao "' + rule.name + '".');
        }
    });
}

function isRuleEffectiveAt(rule, now) {
    const validFrom = rule && rule.validFrom ? new Date(rule.validFrom) : null;
    const validUntil = rule && rule.validUntil ? new Date(rule.validUntil) : null;

    if (!validFrom || Number.isNaN(validFrom.getTime())) {
        return false;
    }

    if (validFrom > now) {
        return false;
    }

    if (validUntil && !Number.isNaN(validUntil.getTime()) && validUntil < now) {
        return false;
    }

    return true;
}

function compareValues(fieldType, actualValue, operator, expectedValue) {
    if (actualValue == null) {
        return false;
    }

    const normalizedExpected = normalizeInputValueByType(fieldType, expectedValue);

    if (Array.isArray(actualValue) || Array.isArray(normalizedExpected)) {
        const actualValues = Array.isArray(actualValue) ? actualValue : [actualValue];
        const expectedValues = Array.isArray(normalizedExpected) ? normalizedExpected : [normalizedExpected];

        switch (operator) {
            case "equals":
                return hasSameValueSet(actualValues, expectedValues);
            case "not_equals":
                return !hasSameValueSet(actualValues, expectedValues);
            case "contains":
                return containsAllValues(actualValues, expectedValues);
            case "in_set":
                return containsAllValues(expectedValues, actualValues);
            default:
                return false;
        }
    }

    switch (operator) {
        case "equals": return actualValue === normalizedExpected;
        case "not_equals": return actualValue !== normalizedExpected;
        case "greater_than": return actualValue > normalizedExpected;
        case "greater_or_equal": return actualValue >= normalizedExpected;
        case "less_than": return actualValue < normalizedExpected;
        case "less_or_equal": return actualValue <= normalizedExpected;
        case "contains": return String(actualValue).toLowerCase().includes(String(normalizedExpected).toLowerCase());
        case "in_set": return String(expectedValue || "").split(",").map((item) => normalizeInputValueByType(fieldType, item.trim())).includes(actualValue);
        case "is_true": return actualValue === true;
        case "is_false": return actualValue === false;
        default: return false;
    }
}

function hasSameValueSet(left, right) {
    return left.length === right.length
        && containsAllValues(left, right)
        && containsAllValues(right, left);
}

function containsAllValues(haystack, needles) {
    return needles.every((needle) => haystack.some((candidate) => candidate === needle));
}

function upsertStoreRecord(collection, record) {
    const index = collection.findIndex((item) => Number(item.id) === Number(record.id));
    if (index >= 0) {
        collection[index] = record;
    } else {
        collection.push(record);
    }
}

function assertUniqueByCode(collection, code, label, ignoreId) {
    const duplicated = collection.some((item) => String(item.code || "").toUpperCase() === String(code || "").toUpperCase() && (ignoreId == null || Number(item.id) !== Number(ignoreId)));
    if (duplicated) {
        throw new Error("Ja existe outro cadastro de " + label + " com o mesmo codigo.");
    }
}

function getMockCollectionLabel(collectionName) {
    switch (collectionName) {
        case "parameterGroups":
            return "grupo de parametros";
        case "databaseRepositories":
            return "repositorio BD";
        case "apiRepositories":
            return "repositorio API";
        default:
            return collectionName;
    }
}

function normalizeInputValueByType(fieldType, value) {
    if (Array.isArray(value)) {
        return value
            .map((item) => normalizeInputValueByType(fieldType, item))
            .filter((item) => item != null && item !== "");
    }

    if (value == null || value === "") {
        return null;
    }

    switch (fieldType) {
        case "number":
            return Number(value);
        case "parameter":
            return readInteger(value, null);
        case "boolean":
            return value === true || value === "true" || value === 1 || value === "1";
        case "date":
            return kendo.toString(kendo.parseDate(value), "yyyy-MM-dd");
        default:
            return String(value).trim();
    }
}

function serializeTypedValue(fieldType, value) {
    return normalizeInputValueByType(fieldType, value);
}

function normalizeErrorMessage(error) {
    if (!error) {
        return "Ocorreu um erro inesperado.";
    }
    if (typeof error === "string") {
        return mapKnownErrorMessage(error);
    }
    if (error.message) {
        return mapKnownErrorMessage(error.message);
    }
    if (error.xhr && error.xhr.responseText) {
        return mapKnownErrorMessage(error.xhr.responseText);
    }
    return "Ocorreu um erro inesperado.";
}

function mapKnownErrorMessage(message) {
    const source = String(message || "").trim();
    if (!source) {
        return "Ocorreu um erro inesperado.";
    }

    return source
        .replace(/^code:\s*/i, "")
        .replace(/^name:\s*/i, "");
}

function isExpectedUserFacingError(message) {
    const normalizedMessage = String(message || "").toLowerCase();
    return normalizedMessage.startsWith("nao e possivel excluir")
        || normalizedMessage.startsWith("ja existe outro")
        || normalizedMessage.startsWith("ja existe outra")
        || normalizedMessage.startsWith("esta regra ja possui")
        || normalizedMessage.startsWith("a condicao obrigatoria")
        || normalizedMessage.includes("parametro referenciado")
        || normalizedMessage.includes("regra valida do parametro")
        || normalizedMessage.includes("tipo parametro")
        || normalizedMessage.includes("precisa apontar")
        || normalizedMessage.includes("referencia uma condicao inexistente")
        || normalizedMessage.includes("selecione")
        || normalizedMessage.includes("informe")
        || normalizedMessage.includes("vigencia");
}

function readResourceId(item) {
    if (!item) {
        return null;
    }
    if (item.id != null) {
        return Number(item.id);
    }
    if (typeof item["@id"] === "string") {
        return extractIdFromIri(item["@id"]);
    }
    return null;
}

function readRelationId(value) {
    if (!value) {
        return null;
    }
    if (typeof value === "number") {
        return Number(value);
    }
    if (typeof value === "string") {
        return extractIdFromIri(value);
    }
    return readResourceId(value);
}

function readInteger(value, fallback = 0) {
    if (value == null || value === "") {
        return fallback;
    }

    const parsed = Number(value);
    return Number.isFinite(parsed) ? Math.trunc(parsed) : fallback;
}

function normalizeManualPriority(value) {
    if (value == null || value === "") {
        return null;
    }

    const parsed = Number(value);
    return Number.isFinite(parsed) ? Math.trunc(parsed) : null;
}

function extractIdFromIri(iri) {
    const match = String(iri || "").match(/\/(\d+)$/);
    return match ? Number(match[1]) : null;
}

function parseOptions(value) {
    return String(value || "")
        .split(/[\n,;]/)
        .map((item) => item.trim())
        .filter(Boolean);
}

function splitLines(value) {
    return String(value || "")
        .split(/\r?\n/)
        .map((item) => item.trim())
        .filter(Boolean);
}

function normalizeCode(value) {
    const source = trimText(value);
    if (!source) {
        return "ITEM_" + Date.now();
    }

    return source
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .replace(/[^a-zA-Z0-9]+/g, "_")
        .replace(/^_+|_+$/g, "")
        .toUpperCase();
}

function trimText(value) {
    return String(value || "").trim();
}

function trimNullableText(value) {
    const trimmed = trimText(value);
    return trimmed ? trimmed : null;
}

function normalizeSearchText(value) {
    return trimText(value)
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .toLocaleLowerCase("pt-BR");
}

function matchesCaseInsensitiveSearch(searchTerm, values) {
    const normalizedSearchTerm = normalizeSearchText(searchTerm);
    if (!normalizedSearchTerm) {
        return true;
    }

    return (values || []).some((value) => normalizeSearchText(value).includes(normalizedSearchTerm));
}

function getSubscriberConnectionTypeLabel(value) {
    return resolveOptionLabel(SUBSCRIBER_CONNECTION_TYPES, value);
}

function getSyncPolicyModeLabel(value) {
    return resolveOptionLabel(SYNC_POLICY_MODES, value);
}

function getSyncTargetTableLabel(value) {
    return resolveOptionLabel(SYNC_TARGET_TABLES, value);
}

function getSyncPendingStatusLabel(value) {
    return resolveOptionLabel(SYNC_PENDING_STATUSES, value);
}

function getSyncPendingOperationLabel(value) {
    return resolveOptionLabel(SYNC_PENDING_OPERATIONS, value);
}

function resolveOptionLabel(options, value) {
    const option = (options || []).find((item) => item.value === value);
    return option ? option.label : (value || "-");
}

function buildSubscriberConnectionTarget(item) {
    if (!item) {
        return "-";
    }

    if (item.connectionType === "api") {
        return item.apiBaseUrl || "-";
    }

    const parts = [item.host, item.port, item.databaseName, item.schemaName ? "schema " + item.schemaName : ""].filter(Boolean);
    return parts.join(" | ") || "-";
}

function buildValidityLabel(validFrom, validUntil) {
    return formatDateTime(validFrom) + " ate " + (validUntil ? formatDateTime(validUntil) : "sem fim");
}

function buildSynchronizationPolicyLabel(item) {
    if (!item) {
        return "-";
    }

    return [
        "#" + item.id,
        getSyncTargetTableLabel(item.targetTable),
        getSyncPolicyModeLabel(item.mode),
        resolveSubscriberName(item.subscriberId) || "todos",
    ].filter(Boolean).join(" | ");
}

function buildSynchronizationPendingSource(item) {
    if (!item) {
        return "-";
    }

    const id = item.sourceObjectId == null ? "" : " #" + item.sourceObjectId;
    return (item.sourceObjectType || "-") + id;
}

function formatDateTime(value) {
    if (!value) {
        return "-";
    }

    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? String(value) : date.toLocaleString("pt-BR");
}

function formatDate(value) {
    if (!value) {
        return "-";
    }

    if (typeof value === "string" && /^\d{4}-\d{2}-\d{2}$/.test(value)) {
        const [year, month, day] = value.split("-");
        return day + "/" + month + "/" + year;
    }

    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? String(value) : date.toLocaleDateString("pt-BR");
}

function normalizeDateOnly(value) {
    if (!value) {
        return null;
    }

    if (typeof value === "string" && /^\d{4}-\d{2}-\d{2}$/.test(value)) {
        const [year, month, day] = value.split("-").map((item) => Number(item));
        return new Date(year, month - 1, day);
    }

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) {
        return null;
    }

    return new Date(date.getFullYear(), date.getMonth(), date.getDate());
}

function compareDateDesc(left, right) {
    return new Date(right).getTime() - new Date(left).getTime();
}

function nextId(collection) {
    return collection.reduce((max, item) => Math.max(max, Number(item.id) || 0), 0) + 1;
}

function sortByName(left, right) {
    return String(left.name || left.label || "").localeCompare(String(right.name || right.label || ""), "pt-BR");
}

function clone(value) {
    return JSON.parse(JSON.stringify(value));
}

function isBlank(value) {
    return value == null || String(value).trim() === "";
}

function isEmptyEvaluationValue(value, fieldType) {
    if (Array.isArray(value)) {
        return value.length === 0;
    }

    return fieldType === "boolean" ? value == null : value == null || value === "";
}

function capitalize(value) {
    return value ? value.charAt(0).toUpperCase() + value.slice(1) : "";
}

function htmlEncode(value) {
    return kendo.htmlEncode(String(value == null ? "" : value));
}




