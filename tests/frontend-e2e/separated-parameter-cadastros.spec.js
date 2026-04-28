const { test, expect } = require("@playwright/test");
const { buildParameterConditionStore } = require("./support/mock-store");
const {
    assertNoPageErrors,
    bootstrapMockPage,
    readMockStore,
    selectGridRowByText,
} = require("./support/page-utils");

test.describe("Cadastros do parametro em paginas separadas", () => {
    test("validacoes cruzadas usam lista e formulario separados com appbar", async ({ page }) => {
        const store = buildParameterConditionStore();
        store.validationRules = [
            {
                id: 1,
                parameterId: 2,
                code: "VALIDA_REGRA",
                name: "Valida regra origem",
                active: true,
                message: "Regra origem invalida.",
                description: "Validacao usada pela suite.",
                criteria: [{ sourceType: "condition", sourceId: 2, operator: "equals", value: 1 }],
                targetType: "condition",
                targetFieldId: 2,
                allowedValues: [1],
            },
        ];

        const pageErrors = await bootstrapMockPage(page, "/validacoes.html", store, { activeParameterId: 2, preserveMockStoreOnNavigation: true });
        await assertNoPageErrors(pageErrors);
        await expect(page.locator("#validationRulesGrid")).toContainText("Valida regra origem");

        await selectGridRowByText(page, "#validationRulesGrid", "Valida regra origem");
        await page.click("#editValidationRuleButton");
        await expect(page).toHaveURL(/validacao-form\.html/);
        await expect(page.locator("#validationRuleFormModeMessage")).toHaveText("Modo alteracao.");
        await expect(page.locator("#includeValidationRuleFormButton")).toBeDisabled();
        await expect(page.locator("#confirmValidationRuleFormButton")).toBeEnabled();
        await assertNoPageErrors(pageErrors);
    });

    test("regras usam lista e formulario separados mantendo nova versao", async ({ page }) => {
        const store = buildParameterConditionStore();
        const pageErrors = await bootstrapMockPage(page, "/regras.html", store, { activeParameterId: 1, preserveMockStoreOnNavigation: true });
        await assertNoPageErrors(pageErrors);
        await expect(page.locator("#rulesGrid")).toContainText("Regra MG origem");

        await selectGridRowByText(page, "#rulesGrid", "Regra MG origem");
        await page.click("#editRuleButton");
        await expect(page).toHaveURL(/regra-form\.html/);
        await expect(page.locator("#ruleFormModeMessage")).toHaveText("Modo nova versao.");
        await expect(page.locator("#includeRuleFormButton")).toBeDisabled();
        await expect(page.locator("#confirmRuleFormButton")).toBeEnabled();

        await page.click("#confirmRuleFormButton");
        await expect(page).toHaveURL(/regras\.html/);

        const updatedStore = await readMockStore(page);
        const copiedRules = updatedStore.rules.filter((item) => item.name === "Regra MG origem");
        expect(copiedRules).toHaveLength(2);
        await assertNoPageErrors(pageErrors);
    });
});
