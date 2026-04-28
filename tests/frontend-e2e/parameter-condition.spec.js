const { test, expect } = require("@playwright/test");
const { buildParameterConditionStore } = require("./support/mock-store");
const {
    assertNoPageErrors,
    bootstrapMockPage,
    openWorkspaceTab,
    readMockStore,
    selectActiveParameter,
    setFirstClauseCondition,
    setRuleEditorDropDownValue,
    setRuleEditorTextValue,
    waitForAppReady,
} = require("./support/page-utils");

test.describe("Condicao do tipo parametro", () => {
    test("editor de condicao oferece o tipo parametro e o editor de resultado nao oferece", async ({ page }) => {
        const pageErrors = await bootstrapMockPage(page, "/condicoes.html", buildParameterConditionStore(), { activeParameterId: 2, preserveMockStoreOnNavigation: true });
        await assertNoPageErrors(pageErrors);

        await page.click("#newConditionButton");
        await expect(page).toHaveURL(/condicao-form\.html/);
        await waitForAppReady(page);

        const conditionTypes = await page.evaluate(() => {
            const widget = window.jQuery("#general-crud-fieldType").data("kendoDropDownList");
            return widget.dataSource.data().toJSON().map((item) => item.label || item.value);
        });
        expect(conditionTypes).toContain("Parametro");

        await page.evaluate(() => {
            const widget = window.jQuery("#general-crud-fieldType").data("kendoDropDownList");
            widget.value("parameter");
            widget.trigger("change");
        });
        await expect(page.locator("#generalCrudForm .editor-field", { hasText: "Parametro referenciado" })).toBeVisible();
        await expect(page.locator("#generalCrudForm .editor-field", { hasText: "Origem dos valores" })).not.toBeVisible();

        await page.goto("/campos-resultado.html?api=0", { waitUntil: "networkidle" });
        await waitForAppReady(page);
        await page.click("#newResultFieldButton");
        await expect(page).toHaveURL(/campo-resultado-form\.html/);
        await waitForAppReady(page);

        const resultFieldTypes = await page.evaluate(() => {
            const widget = window.jQuery("#general-crud-fieldType").data("kendoDropDownList");
            return widget.dataSource.data().toJSON().map((item) => item.label || item.value);
        });
        expect(resultFieldTypes).not.toContain("Parametro");
    });

    test("condicao do tipo lista trava a origem em listas genericas e libera ao mudar o tipo", async ({ page }) => {
        const pageErrors = await bootstrapMockPage(page, "/condicoes.html", buildParameterConditionStore(), { activeParameterId: 2, preserveMockStoreOnNavigation: true });
        await assertNoPageErrors(pageErrors);

        await page.click("#newConditionButton");
        await expect(page).toHaveURL(/condicao-form\.html/);
        await waitForAppReady(page);

        await page.evaluate(() => {
            const widget = window.jQuery("#general-crud-fieldType").data("kendoDropDownList");
            widget.value("option");
            widget.trigger("change");
        });

        const lockedSourceState = await page.evaluate(() => {
            const widget = window.jQuery("#general-crud-sourceType").data("kendoDropDownList");
            return {
                value: widget.value(),
                enabled: !window.jQuery("#general-crud-sourceType").prop("disabled"),
                options: widget.dataSource.data().toJSON().map((item) => item.label || item.value),
            };
        });
        expect(lockedSourceState.value).toBe("list");
        expect(lockedSourceState.enabled).toBe(false);
        expect(lockedSourceState.options).toEqual(["Listas genericas"]);
        await expect(page.locator("#generalCrudForm .editor-field", { hasText: "Lista reutilizavel" })).toBeVisible();

        await page.evaluate(() => {
            const widget = window.jQuery("#general-crud-fieldType").data("kendoDropDownList");
            widget.value("number");
            widget.trigger("change");
        });

        const unlockedSourceState = await page.evaluate(() => {
            const widget = window.jQuery("#general-crud-sourceType").data("kendoDropDownList");
            return {
                value: widget.value(),
                enabled: !window.jQuery("#general-crud-sourceType").prop("disabled"),
                options: widget.dataSource.data().toJSON().map((item) => item.label || item.value),
            };
        });
        expect(unlockedSourceState.value).toBe("manual");
        expect(unlockedSourceState.enabled).toBe(true);
        expect(unlockedSourceState.options).toEqual(["Manual", "Listas genericas", "Fonte de dados"]);
    });

    test("browse da regra no editor permite escolher regra do parametro referenciado", async ({ page }) => {
        const pageErrors = await bootstrapMockPage(page, "/parametros.html", buildParameterConditionStore(), { activeParameterId: 2, preserveMockStoreOnNavigation: true });
        await assertNoPageErrors(pageErrors);

        await openWorkspaceTab(page, "Regras");
        await page.click("#newRuleButton");
        await expect(page).toHaveURL(/regra-form\.html/);
        await waitForAppReady(page);

        await setRuleEditorTextValue(page, "#ruleNameInput", "Regra criada no teste");
        await setRuleEditorDropDownValue(page, "#ruleOutcomeInput", 2);
        await setFirstClauseCondition(page, 2);

        await page.locator("#ruleClausesContainer .parameter-rule-input button", { hasText: "Buscar regra" }).click();
        await expect(page.locator("#ruleLookupWindow")).toBeVisible();
        await expect(page.locator("#ruleLookupGrid")).toContainText("Regra MG origem");
        await expect(page.locator("#ruleLookupGrid")).toContainText("Faixa");
        await expect(page.locator("#ruleLookupGrid")).toContainText("MG");

        await page.fill("#ruleLookupSearchInput", "mg origem");
        await expect(page.locator("#ruleLookupGrid")).toContainText("Regra MG origem");
        await expect(page.locator("#ruleLookupGrid")).not.toContainText("Regra SP Origem");

        await page.locator("#ruleLookupGrid tbody tr").first().click();
        await page.click("#confirmRuleLookupButton");

        await expect(page.locator("#ruleClausesContainer .parameter-rule-display")).toContainText("Regra MG origem | Faixa MG");

        await page.evaluate(() => document.querySelector("#confirmRuleFormButton").click());
        await expect(page).toHaveURL(/regras\.html/);
        await expect(page.locator("#rulesGrid")).toContainText("Regra criada no teste");

        const store = await readMockStore(page);
        const savedRule = Array.isArray(store.rules)
            ? store.rules.find((item) => item.name === "Regra criada no teste") || null
            : null;

        expect(savedRule).not.toBeNull();
        expect(savedRule.clauses[0].comparisonValue).toBe(1);
    });

    test("avaliacao usa browse para selecionar regra do parametro referenciado", async ({ page }) => {
        const pageErrors = await bootstrapMockPage(page, "/parametros.html", buildParameterConditionStore(), { activeParameterId: 2 });
        await assertNoPageErrors(pageErrors);

        await selectActiveParameter(page, 2);
        await openWorkspaceTab(page, "Avaliacao");

        await expect(page.locator("#evaluationForm")).toContainText("Escolha uma regra do parametro origem.");
        await page.locator("#evaluationForm .parameter-rule-input button", { hasText: "Buscar regra" }).click();
        await expect(page.locator("#ruleLookupWindow")).toBeVisible();
        await page.locator("#ruleLookupGrid tbody tr").first().click();
        await page.click("#confirmRuleLookupButton");

        await expect(page.locator("#evaluationForm .parameter-rule-display")).toContainText("Regra MG origem | Faixa MG");

        await page.click("#runEvaluationButton");

        await expect(page.locator("#evaluationResultCard")).toBeVisible();
        await expect(page.locator("#resultOutcomeName")).toHaveText("Aliquota MG");
        await expect(page.locator("#resultRuleName")).toHaveText("Regra destino MG");
        await expect(page.locator("#resultOutputValuesList")).toContainText("Aliquota");
        await expect(page.locator("#resultOutputValuesList")).toContainText("18");
        await expect(page.locator("#evaluationHistoryGrid")).toContainText("Regra destino MG");
    });

    test("lista de regras filtra por texto sem diferenciar maiusculas e minusculas", async ({ page }) => {
        const pageErrors = await bootstrapMockPage(page, "/parametros.html", buildParameterConditionStore(), { activeParameterId: 1 });
        await assertNoPageErrors(pageErrors);

        await selectActiveParameter(page, 1);
        await openWorkspaceTab(page, "Regras");

        await expect(page.locator("#rulesGrid")).toContainText("Regra MG origem");
        await expect(page.locator("#rulesGrid")).toContainText("Regra SP Origem");

        await page.fill("#ruleSearchInput", "mg origem");

        await expect(page.locator("#rulesGrid")).toContainText("Regra MG origem");
        await expect(page.locator("#rulesGrid")).not.toContainText("Regra SP Origem");
    });
});
