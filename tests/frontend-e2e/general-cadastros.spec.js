const { test, expect } = require("@playwright/test");
const { buildCadastrosGeraisStore } = require("./support/mock-store");
const {
    assertNoPageErrors,
    bootstrapMockPage,
    openWorkspaceTab,
    readMockStore,
    selectGridRowByText,
    setGenericEditorDropDownValue,
    setGenericEditorNumericValue,
    setGenericEditorTextValue,
} = require("./support/page-utils");

test.describe("Cadastros gerais", () => {
    async function waitForGeneralCrudText(page, fieldName) {
        await page.waitForFunction((name) => {
            return typeof window.jQuery === "function"
                && Boolean(window.jQuery("#general-crud-" + name).data("kendoTextBox"));
        }, fieldName);
    }

    async function getGeneralCrudDropdownOptions(page, fieldName) {
        return page.evaluate((name) => {
            const widget = window.jQuery("#general-crud-" + name).data("kendoDropDownList");
            return widget ? widget.dataSource.data().toJSON().map((item) => item.label || item.name || item.value) : [];
        }, fieldName);
    }

    test("home permite configurar o cache global de busca", async ({ page }) => {
        const pageErrors = await bootstrapMockPage(page, "/index.html", buildCadastrosGeraisStore(), { preserveMockStoreOnNavigation: true });
        await assertNoPageErrors(pageErrors);

        await page.click("#openGlobalCacheSettingsButton");
        await expect(page.locator("#genericEditorWindow")).toBeVisible();
        await expect(page.locator('[data-field-name="enabled"]')).toContainText("Cache global ativo");

        await page.evaluate(() => {
            $("#generic-editor-enabled").data("kendoSwitch").check(false);
        });
        await page.click("#saveGenericEditorButton");

        await page.waitForFunction(() => {
            const store = JSON.parse(window.localStorage.getItem("decision-engine-mock-store-v2") || "{}");
            return Array.isArray(store.systemSettings)
                && store.systemSettings.some((item) => item.code === "RULE_LOOKUP_CACHE_ENABLED" && item.value === "false");
        });

        const store = await readMockStore(page);
        expect(store.systemSettings).toContainEqual(expect.objectContaining({
            code: "RULE_LOOKUP_CACHE_ENABLED",
            value: "false",
        }));
    });

    test("home permite configurar origem fiscal dos tenants", async ({ page }) => {
        const pageErrors = await bootstrapMockPage(page, "/index.html", buildCadastrosGeraisStore(), { preserveMockStoreOnNavigation: true });
        await assertNoPageErrors(pageErrors);

        await page.click("#openTenantSourceSettingsButton");
        await expect(page.locator("#genericEditorWindow")).toBeVisible();
        await setGenericEditorDropDownValue(page, "sourceMode", "fiscal_db");
        await expect(page.locator('[data-field-name="fiscalDsn"]')).toBeVisible();
        await setGenericEditorTextValue(page, "fiscalDsn", "postgresql://db.local:5432/fiscal");
        await setGenericEditorTextValue(page, "fiscalUser", "fiscal_user");
        await setGenericEditorTextValue(page, "fiscalPassword", "segredo");
        await page.click("#saveGenericEditorButton");

        await page.waitForFunction(() => {
            const store = JSON.parse(window.localStorage.getItem("decision-engine-mock-store-v2") || "{}");
            return Array.isArray(store.systemSettings)
                && store.systemSettings.some((item) => item.code === "TENANT_SOURCE_MODE" && item.value === "fiscal_db")
                && store.systemSettings.some((item) => item.code === "TENANT_FISCAL_DB_DSN" && item.value === "postgresql://db.local:5432/fiscal");
        });

        const store = await readMockStore(page);
        expect(store.systemSettings).toEqual(expect.arrayContaining([
            expect.objectContaining({ code: "TENANT_SOURCE_MODE", value: "fiscal_db" }),
            expect.objectContaining({ code: "TENANT_FISCAL_DB_DSN", value: "postgresql://db.local:5432/fiscal" }),
            expect.objectContaining({ code: "TENANT_FISCAL_DB_USER", value: "fiscal_user" }),
            expect.objectContaining({ code: "TENANT_FISCAL_DB_PASSWORD", value: "segredo" }),
        ]));
        await assertNoPageErrors(pageErrors);
    });

    test("home permite configurar origem api dos tenants", async ({ page }) => {
        const pageErrors = await bootstrapMockPage(page, "/index.html", buildCadastrosGeraisStore(), { preserveMockStoreOnNavigation: true });
        await assertNoPageErrors(pageErrors);

        await page.click("#openTenantSourceSettingsButton");
        await expect(page.locator("#genericEditorWindow")).toBeVisible();
        await setGenericEditorDropDownValue(page, "sourceMode", "api");
        await expect(page.locator('[data-field-name="apiListUrl"]')).toBeVisible();
        await setGenericEditorTextValue(page, "apiListUrl", "https://central.example.com/api/tenant_provider/tenants");
        await setGenericEditorTextValue(page, "apiFindUrl", "https://central.example.com/api/tenants/{customCode}");
        await setGenericEditorTextValue(page, "apiHeaders", "{ \"Authorization\": \"Bearer token\" }");
        await page.click("#saveGenericEditorButton");

        await page.waitForFunction(() => {
            const store = JSON.parse(window.localStorage.getItem("decision-engine-mock-store-v2") || "{}");
            return Array.isArray(store.systemSettings)
                && store.systemSettings.some((item) => item.code === "TENANT_SOURCE_MODE" && item.value === "api")
                && store.systemSettings.some((item) => item.code === "TENANT_API_LIST_URL" && item.value === "https://central.example.com/api/tenant_provider/tenants");
        });

        const store = await readMockStore(page);
        expect(store.systemSettings).toEqual(expect.arrayContaining([
            expect.objectContaining({ code: "TENANT_SOURCE_MODE", value: "api" }),
            expect.objectContaining({ code: "TENANT_API_LIST_URL", value: "https://central.example.com/api/tenant_provider/tenants" }),
            expect.objectContaining({ code: "TENANT_API_FIND_URL", value: "https://central.example.com/api/tenants/{customCode}" }),
            expect.objectContaining({ code: "TENANT_API_HEADERS", value: "{ \"Authorization\": \"Bearer token\" }" }),
        ]));
        await assertNoPageErrors(pageErrors);
    });

    test("home permite criar lista reutilizavel e item da lista", async ({ page }) => {
        const pageErrors = await bootstrapMockPage(page, "/index.html", buildCadastrosGeraisStore(), { preserveMockStoreOnNavigation: true });
        await assertNoPageErrors(pageErrors);
        await expect(page.locator(".metric-card")).toHaveCount(0);

        await page.click("#openOptionListsCatalogButton");
        await expect(page).toHaveURL(/listas\.html/);
        await page.click("#newOptionListButton");
        await expect(page).toHaveURL(/lista-form\.html/);
        await waitForGeneralCrudText(page, "code");
        await setGenericEditorTextValue(page, "code", "CANAIS_FISCAIS", "general-crud-");
        await setGenericEditorTextValue(page, "name", "Canais fiscais", "general-crud-");
        await setGenericEditorTextValue(page, "description", "Lista usada nos testes da home.", "general-crud-");
        await page.click("#confirmGeneralCrudFormButton");

        await page.waitForFunction(() => {
            const store = JSON.parse(window.localStorage.getItem("decision-engine-mock-store-v2") || "{}");
            return Array.isArray(store.optionLists) && store.optionLists.some((item) => item.name === "Canais fiscais");
        });

        await expect(page).toHaveURL(/listas\.html/);
        await expect(page.locator("#optionListsGrid")).toContainText("Canais fiscais");
        await selectGridRowByText(page, "#optionListsGrid", "Canais fiscais");
        await page.click("#manageOptionListItemsButton");
        await expect(page).toHaveURL(/itens-lista\.html/);

        await page.click("#newListItemButton");
        await expect(page).toHaveURL(/item-lista-form\.html/);
        await waitForGeneralCrudText(page, "code");
        await setGenericEditorTextValue(page, "code", "CANAL_WEB", "general-crud-");
        await setGenericEditorTextValue(page, "label", "Canal web", "general-crud-");
        await setGenericEditorTextValue(page, "value", "web", "general-crud-");
        await setGenericEditorNumericValue(page, "sortOrder", 10, "general-crud-");
        await page.click("#confirmGeneralCrudFormButton");

        await page.waitForFunction(() => {
            const store = JSON.parse(window.localStorage.getItem("decision-engine-mock-store-v2") || "{}");
            return Array.isArray(store.optionListItems) && store.optionListItems.some((item) => item.label === "Canal web");
        });

        await expect(page).toHaveURL(/itens-lista\.html/);
        await expect(page.locator("#optionListItemsGrid")).toContainText("Canal web");

        const store = await readMockStore(page);
        expect(store.optionLists).toHaveLength(1);
        expect(store.optionListItems).toHaveLength(1);
        expect(store.optionListItems[0].value).toBe("web");
    });

    test("home permite criar repositorio BD e fonte de dados associada", async ({ page }) => {
        const pageErrors = await bootstrapMockPage(page, "/index.html", buildCadastrosGeraisStore(), { preserveMockStoreOnNavigation: true });
        await assertNoPageErrors(pageErrors);

        await page.click("#openDatabaseRepositoriesCatalogButton");
        await expect(page).toHaveURL(/repositorios-bd\.html/);
        await page.click("#newDatabaseRepositoryButton");
        await expect(page).toHaveURL(/repositorio-bd-form\.html/);
        await waitForGeneralCrudText(page, "code");
        await setGenericEditorTextValue(page, "code", "ERP_FISCAL", "general-crud-");
        await setGenericEditorTextValue(page, "name", "ERP fiscal", "general-crud-");
        await setGenericEditorDropDownValue(page, "driver", "pdo_pgsql", "general-crud-");
        await setGenericEditorTextValue(page, "host", "db.local", "general-crud-");
        await setGenericEditorNumericValue(page, "port", 5432, "general-crud-");
        await setGenericEditorTextValue(page, "databaseName", "erp_fiscal", "general-crud-");
        await setGenericEditorTextValue(page, "schemaName", "public", "general-crud-");
        await setGenericEditorTextValue(page, "username", "integracao", "general-crud-");
        await setGenericEditorTextValue(page, "password", "segredo", "general-crud-");
        await setGenericEditorTextValue(page, "description", "Repositorio BD criado pela suite.", "general-crud-");
        await page.click("#confirmGeneralCrudFormButton");

        await page.waitForFunction(() => {
            const store = JSON.parse(window.localStorage.getItem("decision-engine-mock-store-v2") || "{}");
            return Array.isArray(store.databaseRepositories) && store.databaseRepositories.some((item) => item.name === "ERP fiscal");
        });

        await expect(page).toHaveURL(/repositorios-bd\.html/);
        await expect(page.locator("#databaseRepositoriesGrid")).toContainText("ERP fiscal");

        await page.goto("/fontes-dados.html?api=0", { waitUntil: "networkidle" });
        await page.click("#newDataSourceButton");
        await expect(page).toHaveURL(/fonte-dados-form\.html/);
        await waitForGeneralCrudText(page, "code");
        await setGenericEditorTextValue(page, "code", "CLIENTES_ATIVOS", "general-crud-");
        await setGenericEditorTextValue(page, "name", "Clientes ativos", "general-crud-");
        await setGenericEditorDropDownValue(page, "repositoryType", "db", "general-crud-");
        await setGenericEditorDropDownValue(page, "databaseRepositoryId", 1, "general-crud-");
        await setGenericEditorTextValue(page, "sqlQuery", "select id, nome from clientes where ativo = 1", "general-crud-");
        await setGenericEditorTextValue(page, "description", "Fonte BD criada pela suite.", "general-crud-");
        await page.click("#confirmGeneralCrudFormButton");

        await page.waitForFunction(() => {
            const store = JSON.parse(window.localStorage.getItem("decision-engine-mock-store-v2") || "{}");
            return Array.isArray(store.dataSources) && store.dataSources.some((item) => item.name === "Clientes ativos");
        });

        await expect(page).toHaveURL(/fontes-dados\.html/);
        await expect(page.locator("#dataSourcesGrid")).toContainText("Clientes ativos");

        const store = await readMockStore(page);
        expect(store.databaseRepositories).toHaveLength(1);
        expect(store.dataSources).toHaveLength(1);
        expect(store.dataSources[0].databaseRepositoryId).toBe(1);
        expect(store.dataSources[0].repositoryType).toBe("db");
    });

    test("pagina de grupos cria grupo geral e combo de parametro passa a usa-lo", async ({ page }) => {
        const pageErrors = await bootstrapMockPage(page, "/index.html", buildCadastrosGeraisStore(), { preserveMockStoreOnNavigation: true });
        await assertNoPageErrors(pageErrors);

        await page.click("#openParameterGroupsCatalogButton");
        await expect(page).toHaveURL(/grupos-parametros\.html/);
        await page.click("#newParameterGroupButton");
        await expect(page).toHaveURL(/grupo-parametro-form\.html/);
        await waitForGeneralCrudText(page, "code");
        await setGenericEditorTextValue(page, "code", "FISCAL_AVANCADO", "general-crud-");
        await setGenericEditorTextValue(page, "name", "Fiscal avancado", "general-crud-");
        await setGenericEditorTextValue(page, "description", "Grupo criado pela suite para o combo.", "general-crud-");
        await page.click("#confirmGeneralCrudFormButton");

        await page.waitForFunction(() => {
            const store = JSON.parse(window.localStorage.getItem("decision-engine-mock-store-v2") || "{}");
            return Array.isArray(store.parameterGroups) && store.parameterGroups.some((item) => item.name === "Fiscal avancado");
        });

        await expect(page).toHaveURL(/grupos-parametros\.html/);
        await expect(page.locator("#parameterGroupsGrid")).toContainText("Fiscal avancado");
        await page.goto("/parametros.html?api=0", { waitUntil: "networkidle" });
        await page.waitForFunction(() => Boolean(window.jQuery("#parameterSelector").data("kendoDropDownList")));

        await page.click("#newParameterButton");
        await expect(page).toHaveURL(/parametro-form\.html/);
        await waitForGeneralCrudText(page, "code");

        const options = await getGeneralCrudDropdownOptions(page, "parameterGroupId");
        expect(options).toContain("Grupo base");
        expect(options).toContain("Fiscal avancado");

        await setGenericEditorTextValue(page, "code", "PARAM_NOVO", "general-crud-");
        await setGenericEditorTextValue(page, "name", "Parametro novo", "general-crud-");
        await setGenericEditorDropDownValue(page, "parameterGroupId", 2, "general-crud-");
        await page.click("#confirmGeneralCrudFormButton");

        await page.waitForFunction(() => {
            const store = JSON.parse(window.localStorage.getItem("decision-engine-mock-store-v2") || "{}");
            return Array.isArray(store.parameters) && store.parameters.some((item) => item.name === "Parametro novo");
        });

        const store = await readMockStore(page);
        expect(store.parameterGroups).toHaveLength(2);
        expect(store.parameters.at(-1).parameterGroupId).toBe(2);
        expect(store.parameters.at(-1).groupName).toBe("Fiscal avancado");
        await assertNoPageErrors(pageErrors);
    });

    test("formulario de parametro recarrega grupos antes de abrir o combo", async ({ page }) => {
        const pageErrors = await bootstrapMockPage(page, "/parametros.html", buildCadastrosGeraisStore(), { activeParameterId: 1, preserveMockStoreOnNavigation: true });
        await assertNoPageErrors(pageErrors);

        await page.evaluate(() => {
            const key = "decision-engine-mock-store-v2";
            const store = JSON.parse(window.localStorage.getItem(key) || "{}");
            store.parameterGroups = Array.isArray(store.parameterGroups) ? store.parameterGroups : [];
            store.parameterGroups.push({
                id: 2,
                code: "GRUPO_RECENTE",
                name: "Grupo recente",
                description: "Grupo criado depois que a tela foi carregada.",
            });
            window.localStorage.setItem(key, JSON.stringify(store));
        });

        await page.click("#newParameterButton");
        await expect(page).toHaveURL(/parametro-form\.html/);
        await waitForGeneralCrudText(page, "code");

        const options = await getGeneralCrudDropdownOptions(page, "parameterGroupId");
        expect(options).toContain("Grupo base");
        expect(options).toContain("Grupo recente");
    });

    test("formulario de parametro usa DatePicker na data de desativacao", async ({ page }) => {
        const pageErrors = await bootstrapMockPage(page, "/parametros.html", buildCadastrosGeraisStore(), { activeParameterId: 1, preserveMockStoreOnNavigation: true });
        await assertNoPageErrors(pageErrors);

        await page.click("#newParameterButton");
        await expect(page).toHaveURL(/parametro-form\.html/);
        await waitForGeneralCrudText(page, "code");

        const hasDatePicker = await page.evaluate(() => Boolean(window.jQuery("#general-crud-deactivationDate").data("kendoDatePicker")));
        expect(hasDatePicker).toBe(true);

        await setGenericEditorTextValue(page, "code", "PARAM_DATA", "general-crud-");
        await setGenericEditorTextValue(page, "name", "Parametro com data", "general-crud-");
        await page.evaluate(() => {
            const widget = window.jQuery("#general-crud-deactivationDate").data("kendoDatePicker");
            widget.value(new Date("2028-06-15T00:00:00"));
            window.jQuery("#general-crud-deactivationDate").trigger("change");
        });
        await page.click("#confirmGeneralCrudFormButton");

        await page.waitForFunction(() => {
            const store = JSON.parse(window.localStorage.getItem("decision-engine-mock-store-v2") || "{}");
            return Array.isArray(store.parameters) && store.parameters.some((item) => item.name === "Parametro com data");
        });

        const store = await readMockStore(page);
        expect(store.parameters.at(-1).deactivationDate).toBe("2028-06-15");
    });

    test("botao nova regra abre o editor mesmo sem combinacoes cadastradas", async ({ page }) => {
        const pageErrors = await bootstrapMockPage(page, "/parametros.html", buildCadastrosGeraisStore(), { activeParameterId: 1 });
        await assertNoPageErrors(pageErrors);

        await openWorkspaceTab(page, "Regras");
        await page.click("#newRuleButton");

        await expect(page).toHaveURL(/regra-form\.html/);
        await expect(page.locator("#ruleClausesContainer")).toContainText("ainda nao possui combinacoes de resultados");
        await assertNoPageErrors(pageErrors);
    });

    test("aba resultados permite excluir campo de resultado sem uso", async ({ page }) => {
        const store = buildCadastrosGeraisStore();
        store.resultFields.push({
            id: 1,
            parameterId: 1,
            code: "ALIQUOTA",
            name: "Aliquota",
            fieldType: "number",
            sourceType: "manual",
            optionListId: null,
            dataSourceId: null,
            referencedParameterId: null,
            required: true,
            multipleValues: false,
            options: [],
            description: "Campo usado para validar o botao de excluir.",
        });

        const pageErrors = await bootstrapMockPage(page, "/parametros.html", store, { activeParameterId: 1 });
        await assertNoPageErrors(pageErrors);

        await openWorkspaceTab(page, "Resultados");
        await expect(page.locator("#deleteResultFieldButton")).toBeVisible();
        await selectGridRowByText(page, "#resultFieldsGrid", "Aliquota");

        page.once("dialog", (dialog) => dialog.accept());
        await page.click("#deleteResultFieldButton");

        await page.waitForFunction(() => {
            const storeData = JSON.parse(window.localStorage.getItem("decision-engine-mock-store-v2") || "{}");
            return Array.isArray(storeData.resultFields) && storeData.resultFields.length === 0;
        });

        const updatedStore = await readMockStore(page);
        expect(updatedStore.resultFields).toHaveLength(0);
        await assertNoPageErrors(pageErrors);
    });

    test("combo de parametros renderiza os agrupamentos sem quebrar o popup", async ({ page }) => {
        const store = buildCadastrosGeraisStore();
        store.parameterGroups.push({
            id: 2,
            code: "GRUPO_SECUNDARIO",
            name: "Grupo secundario",
            description: "Segundo agrupamento para validar o estilo.",
        });
        store.parameters.push({
            id: 2,
            code: "PARAM_SECUNDARIO",
            name: "Parametro secundario",
            parameterGroupId: 2,
            groupName: "Grupo secundario",
            deactivationDate: null,
            description: "Parametro extra para formar o segundo grupo.",
        });

        const pageErrors = await bootstrapMockPage(page, "/parametros.html", store, { activeParameterId: 1 });
        await assertNoPageErrors(pageErrors);

        await page.evaluate(() => {
            const widget = window.jQuery("#parameterSelector").data("kendoDropDownList");
            widget.open();
        });

        await page.waitForFunction(() => {
            const nodes = Array.from(document.querySelectorAll(".k-animation-container *, .k-popup *"));
            return nodes.some((node) => node.textContent && node.textContent.trim() === "Grupo base")
                && nodes.some((node) => node.textContent && node.textContent.trim() === "Grupo secundario");
        });

        const popup = page.locator('.k-list-container.k-popup[aria-hidden="false"]').first();
        await expect(popup).toContainText("Grupo base");
        await expect(popup).toContainText("Grupo secundario");
        await assertNoPageErrors(pageErrors);
    });
});
