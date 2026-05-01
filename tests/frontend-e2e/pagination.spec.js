const { test, expect } = require("@playwright/test");
const { buildParameterConditionStore } = require("./support/mock-store");
const {
    assertNoPageErrors,
    bootstrapMockPage,
    selectActiveParameter,
} = require("./support/page-utils");

test.describe("Paginacao nas telas separadas", () => {
    test("pagina de parametros pagina no grid e respeita o filtro de desativados", async ({ page }) => {
        const store = buildParameterConditionStore();
        store.parameters = [];

        for (let index = 1; index <= 12; index += 1) {
            store.parameters.push({
                id: index,
                code: `PARAM_${index}`,
                name: `Parametro ${String(index).padStart(2, "0")}`,
                parameterGroupId: index % 2 === 0 ? 2 : 1,
                groupName: index % 2 === 0 ? "Grupo B" : "Grupo A",
                deactivationDate: null,
                description: `Parametro ${index}`,
            });
        }

        store.parameters.push({
            id: 99,
            code: "PARAM_DESATIVADO",
            name: "Parametro desativado",
            parameterGroupId: 1,
            groupName: "Grupo A",
            deactivationDate: "2025-01-01",
            description: "Parametro oculto por padrao.",
        });

        const pageErrors = await bootstrapMockPage(page, "/parametros.html", store);
        await assertNoPageErrors(pageErrors);

        await expect(page.locator("#parametersGrid tbody tr")).toHaveCount(10);
        await expect(page.locator("#parametersGrid")).not.toContainText("Parametro desativado");

        await page.evaluate(() => window.jQuery("#parametersGrid").data("kendoGrid").dataSource.page(2));
        await expect(page.locator("#parametersGrid tbody tr")).toHaveCount(2);

        await page.check("#showDeactivatedParametersInput");
        await expect(page.locator("#parametersGrid .k-pager-info")).toContainText("13 items");
        await expect(page.locator("#parametersGrid")).toContainText("Parametro desativado");
    });

    test("pagina de condicoes pagina por parametro ativo", async ({ page }) => {
        const store = buildParameterConditionStore();
        store.conditions = [];

        for (let index = 1; index <= 12; index += 1) {
            store.conditions.push({
                id: index,
                parameterId: 1,
                code: `COND_A_${index}`,
                name: `Condicao A ${String(index).padStart(2, "0")}`,
                fieldType: "text",
                sourceType: "manual",
                optionListId: null,
                dataSourceId: null,
                referencedParameterId: null,
                required: false,
                multipleValues: false,
                weight: 0,
                options: [],
                description: `Condicao A ${index}`,
            });
        }

        for (let index = 1; index <= 3; index += 1) {
            store.conditions.push({
                id: 100 + index,
                parameterId: 2,
                code: `COND_B_${index}`,
                name: `Condicao B ${String(index).padStart(2, "0")}`,
                fieldType: "text",
                sourceType: "manual",
                optionListId: null,
                dataSourceId: null,
                referencedParameterId: null,
                required: false,
                multipleValues: false,
                weight: 0,
                options: [],
                description: `Condicao B ${index}`,
            });
        }

        const pageErrors = await bootstrapMockPage(page, "/condicoes.html", store, { activeParameterId: 1 });
        await assertNoPageErrors(pageErrors);

        await expect(page.locator("#conditionsGrid tbody tr")).toHaveCount(10);
        await expect(page.locator("#conditionsGrid")).toContainText("Condicao A 01");
        await expect(page.locator("#conditionsGrid")).not.toContainText("Condicao B 01");

        await page.evaluate(() => window.jQuery("#conditionsGrid").data("kendoGrid").dataSource.page(2));
        await expect(page.locator("#conditionsGrid tbody tr")).toHaveCount(2);

        await selectActiveParameter(page, 2);
        await expect(page.locator("#conditionsGrid tbody tr")).toHaveCount(3);
        await expect(page.locator("#conditionsGrid")).toContainText("Condicao B 01");
        await expect(page.locator("#conditionsGrid")).not.toContainText("Condicao A 01");
    });
});
