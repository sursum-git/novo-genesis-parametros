const { test, expect } = require("@playwright/test");
const { buildDirectValuesStore } = require("./support/mock-store");
const {
    assertNoPageErrors,
    bootstrapMockPage,
    openWorkspaceTab,
    readMockStore,
    setRuleEditorDropDownValue,
    setRuleEditorTextValue,
    waitForAppReady,
} = require("./support/page-utils");

test.describe("Parametro sem condicoes", () => {
    test("permite criar regra sem clausulas e avaliar valores diretos", async ({ page }) => {
        const pageErrors = await bootstrapMockPage(page, "/parametros.html", buildDirectValuesStore(), { activeParameterId: 1, preserveMockStoreOnNavigation: true });
        await assertNoPageErrors(pageErrors);

        await openWorkspaceTab(page, "Regras");
        await page.click("#newRuleButton");
        await expect(page).toHaveURL(/regra-form\.html/);
        await waitForAppReady(page);
        await expect(page.locator("#ruleClausesContainer")).toContainText("Salve a regra sem clausulas");

        await setRuleEditorTextValue(page, "#ruleNameInput", "Regra padrao direta");
        await setRuleEditorDropDownValue(page, "#ruleOutcomeInput", 1);
        await page.evaluate(() => document.querySelector("#confirmRuleFormButton").click());

        await page.waitForFunction(() => {
            const store = JSON.parse(window.localStorage.getItem("decision-engine-mock-store-v2") || "{}");
            return Array.isArray(store.rules) && store.rules.some((item) => item.name === "Regra padrao direta");
        });

        await expect(page).toHaveURL(/regras\.html/);
        await expect(page.locator("#rulesGrid")).toContainText("Regra padrao direta");

        const store = await readMockStore(page);
        const savedRule = Array.isArray(store.rules)
            ? store.rules.find((item) => item.name === "Regra padrao direta") || null
            : null;

        expect(savedRule).not.toBeNull();
        expect(savedRule.clauses).toEqual([]);

        await openWorkspaceTab(page, "Avaliacao");
        await expect(page.locator("#evaluationForm")).toContainText("Este parametro nao possui condicoes");

        await page.click("#runEvaluationButton");

        await expect(page.locator("#evaluationResultCard")).toBeVisible();
        await expect(page.locator("#resultOutcomeName")).toHaveText("Saida direta");
        await expect(page.locator("#resultRuleName")).toHaveText("Regra padrao direta");
        await expect(page.locator("#resultOutputValuesList")).toContainText("Aliquota");
        await expect(page.locator("#resultOutputValuesList")).toContainText("11");
        await expect(page.locator("#evaluationHistoryGrid")).toContainText("Regra padrao direta");

        await assertNoPageErrors(pageErrors);
    });
});
