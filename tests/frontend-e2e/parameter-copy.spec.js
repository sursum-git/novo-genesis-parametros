const { test, expect } = require("@playwright/test");
const { buildParameterCopyStore } = require("./support/mock-store");
const {
    assertNoPageErrors,
    bootstrapMockPage,
    readMockStore,
} = require("./support/page-utils");

test.describe("Assistente de copia de parametro", () => {
    test("remove clausulas de condicoes excluidas ao copiar o parametro", async ({ page }) => {
        const pageErrors = await bootstrapMockPage(page, "/parametros.html", buildParameterCopyStore(), { activeParameterId: 1 });
        await assertNoPageErrors(pageErrors);

        await page.click("#copyParameterButton");
        await expect(page.locator("#parameterCopyWindow")).toBeVisible();

        await page.evaluate(() => {
            window.jQuery("#parameterCopyCodeInput").data("kendoTextBox").value("PARAM_COPIA_FILTRADA");
            window.jQuery("#parameterCopyNameInput").data("kendoTextBox").value("Parametro copia filtrada");
        });
        await page.evaluate(() => document.querySelector("#nextParameterCopyButton").click());

        await expect(page.locator("#parameterCopyBody")).toContainText("Condicoes da copia");
        await page.locator(".copy-step-card", { hasText: "Condicoes da copia" })
            .locator(".copy-draft-item", { hasText: "Cidade" })
            .locator("button", { hasText: "Excluir" })
            .click();

        await expect(page.locator(".copy-step-card", { hasText: "Condicoes da copia" })).not.toContainText("Cidade");

        await page.evaluate(() => document.querySelector("#nextParameterCopyButton").click());
        await expect(page.locator("#parameterCopyStepBadge")).toHaveText("Passo 3 de 4");
        await expect(page.locator("#parameterCopyBody")).toContainText("Regra MG BH");
        await expect(page.locator("#parameterCopyBody")).not.toContainText("Cidade = Belo Horizonte");

        await page.evaluate(() => document.querySelector("#nextParameterCopyButton").click());
        await expect(page.locator("#parameterCopyStepBadge")).toHaveText("Passo 4 de 4");
        await expect(page.locator("#parameterCopyBody")).toContainText("Combinacoes que serao copiadas");
        await page.evaluate(() => document.querySelector("#finishParameterCopyButton").click());

        await page.waitForFunction(() => {
            const store = JSON.parse(window.localStorage.getItem("decision-engine-mock-store-v2") || "{}");
            return Array.isArray(store.parameters) && store.parameters.some((item) => item.name === "Parametro copia filtrada");
        });

        const store = await readMockStore(page);
        const copiedParameter = store.parameters.find((item) => item.name === "Parametro copia filtrada");
        expect(copiedParameter).toBeTruthy();

        const copiedConditions = store.conditions.filter((item) => item.parameterId === copiedParameter.id);
        expect(copiedConditions).toHaveLength(1);
        expect(copiedConditions[0].name).toBe("Estado");

        const copiedRules = store.rules.filter((item) => item.parameterId === copiedParameter.id);
        expect(copiedRules).toHaveLength(1);
        expect(copiedRules[0].clauses).toHaveLength(1);
        expect(copiedRules[0].clauses[0].operator).toBe("equals");
    });
});
