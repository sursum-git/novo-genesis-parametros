const { test, expect } = require("@playwright/test");
const { buildCadastrosGeraisStore } = require("./support/mock-store");
const {
    assertNoPageErrors,
    bootstrapMockPage,
    readMockStore,
    selectGridRowByText,
} = require("./support/page-utils");

function buildSyncStore() {
    return Object.assign(buildCadastrosGeraisStore(), {
        subscribers: [
            { id: 1, code: "CLIENTE_001", name: "Cliente 001", active: true, description: "Cliente inicial.", createdAt: "2026-01-01T00:00:00.000Z" },
        ],
        subscriberConnections: [
            { id: 1, subscriberId: 1, code: "API_PRINCIPAL", name: "API principal", connectionType: "api", host: "", port: null, databaseName: "", schemaName: "param", username: "", passwordSecret: "", apiBaseUrl: "https://cliente.example.com/api", active: true, validFrom: "2026-01-01T00:00:00.000Z", validUntil: null },
        ],
        synchronizationPolicies: [
            { id: 1, targetTable: "decision_rule", mode: "acceptance", subscriberId: 1, parameterGroupId: 1, parameterType: "fiscal", parameterId: 1, requiresAcceptance: true, mandatory: false, active: true, validFrom: "2026-01-01T00:00:00.000Z", validUntil: null, description: "Politica inicial." },
        ],
        synchronizationPendings: [
            { id: 1, subscriberId: 1, policyId: 1, parameterId: 1, status: "awaiting_acceptance", operation: "update", sourceObjectType: "decision_rule", sourceObjectId: 10, payload: { name: "Regra teste" }, payloadText: "{\n  \"name\": \"Regra teste\"\n}", createdAt: "2026-01-02T00:00:00.000Z", acceptedAt: null, appliedAt: null, errorMessage: "" },
        ],
    });
}

async function waitForWidget(page, selector, widgetName) {
    await page.waitForFunction(
        ({ inputSelector, nextWidgetName }) => {
            if (typeof window.jQuery !== "function") {
                return false;
            }

            return Boolean(window.jQuery(inputSelector).data(nextWidgetName));
        },
        { inputSelector: selector, nextWidgetName: widgetName }
    );
}

async function setWidgetValue(page, selector, widgetName, value) {
    await page.evaluate(
        ({ inputSelector, nextWidgetName, nextValue }) => {
            const widget = window.jQuery(inputSelector).data(nextWidgetName);
            if (!widget) {
                throw new Error(`Widget ${nextWidgetName} nao encontrado em ${inputSelector}`);
            }

            widget.value(String(nextValue));
            widget.trigger("change");
        },
        { inputSelector: selector, nextWidgetName: widgetName, nextValue: value }
    );
}

test.describe("Sincronizacao", () => {
    test("pagina central abre links dos cadastros separados", async ({ page }) => {
        const pageErrors = await bootstrapMockPage(page, "/sincronizacao.html", buildSyncStore());
        await assertNoPageErrors(pageErrors);

        await expect(page.locator("body")).toContainText("Central de sincronizacao");
        await expect(page.locator('[data-app-link="subscribers"]')).toHaveAttribute("href", /assinantes\.html/);
        await expect(page.locator('[data-app-link="subscriber-connections"]')).toHaveAttribute("href", /conexoes-assinantes\.html/);
        await expect(page.locator('[data-app-link="sync-policies"]')).toHaveAttribute("href", /politicas-sincronizacao\.html/);
        await expect(page.locator('[data-app-link="sync-pendings"]')).toHaveAttribute("href", /pendencias-sincronizacao\.html/);
    });

    test("cadastro de assinantes usa grid e formulario em paginas separadas", async ({ page }) => {
        const pageErrors = await bootstrapMockPage(page, "/assinantes.html", buildSyncStore(), { preserveMockStoreOnNavigation: true });
        await assertNoPageErrors(pageErrors);

        await expect(page.locator("#subscribersGrid")).toContainText("Cliente 001");
        await page.click("#newSubscriberButton");
        await expect(page).toHaveURL(/assinante-form\.html/);
        await waitForWidget(page, "#subscriberCodeInput", "kendoTextBox");

        await setWidgetValue(page, "#subscriberCodeInput", "kendoTextBox", "CLIENTE_002");
        await setWidgetValue(page, "#subscriberNameInput", "kendoTextBox", "Cliente 002");
        await page.click('button[type="submit"]');
        await expect(page).toHaveURL(/assinantes\.html/);

        const store = await readMockStore(page);
        expect(store.subscribers).toContainEqual(expect.objectContaining({ code: "CLIENTE_002", name: "Cliente 002" }));
    });

    test("formulario de assinante bloqueia campos ate acionar alterar", async ({ page }) => {
        const pageErrors = await bootstrapMockPage(page, "/assinante-form.html?id=1", buildSyncStore(), { preserveMockStoreOnNavigation: true });
        await assertNoPageErrors(pageErrors);
        await waitForWidget(page, "#subscriberCodeInput", "kendoTextBox");

        await expect(page.locator("#confirmSubscriberFormButton")).toBeDisabled();
        await expect(page.locator("#subscriberCodeInput")).toBeDisabled();
        await expect(page.locator("#editSubscriberFormButton")).toBeEnabled();

        await page.click("#editSubscriberFormButton");
        await expect(page.locator("#confirmSubscriberFormButton")).toBeEnabled();
        await expect(page.locator("#subscriberCodeInput")).toBeEnabled();
        await expect(page.locator("#includeSubscriberFormButton")).toBeDisabled();

        await page.click("#cancelSubscriberFormButton");
        await expect(page.locator("#confirmSubscriberFormButton")).toBeDisabled();
        await expect(page.locator("#subscriberCodeInput")).toBeDisabled();
        await expect(page.locator("#includeSubscriberFormButton")).toBeEnabled();
    });

    test("politicas e pendencias podem ser editadas em formularios separados", async ({ page }) => {
        const pageErrors = await bootstrapMockPage(page, "/politicas-sincronizacao.html", buildSyncStore(), { preserveMockStoreOnNavigation: true });
        await assertNoPageErrors(pageErrors);

        await selectGridRowByText(page, "#synchronizationPoliciesGrid", "Regra");
        await page.click("#editSynchronizationPolicyButton");
        await expect(page).toHaveURL(/politica-sincronizacao-form\.html/);
        await waitForWidget(page, "#syncPolicyModeInput", "kendoDropDownList");
        await setWidgetValue(page, "#syncPolicyModeInput", "kendoDropDownList", "mandatory");
        await page.click('button[type="submit"]');
        await expect(page).toHaveURL(/politicas-sincronizacao\.html/);

        await page.goto("/pendencias-sincronizacao.html?api=0", { waitUntil: "networkidle" });
        await selectGridRowByText(page, "#synchronizationPendingsGrid", "Cliente 001");
        await page.click("#editSynchronizationPendingButton");
        await expect(page).toHaveURL(/pendencia-sincronizacao-form\.html/);
        await waitForWidget(page, "#syncPendingStatusInput", "kendoDropDownList");
        await page.click("#acceptSynchronizationPendingButton");

        await page.waitForFunction(() => {
            const store = JSON.parse(window.localStorage.getItem("decision-engine-mock-store-v2") || "{}");
            return store.synchronizationPendings && store.synchronizationPendings[0] && store.synchronizationPendings[0].status === "accepted";
        });

        const store = await readMockStore(page);
        expect(store.synchronizationPolicies[0].mode).toBe("mandatory");
        expect(store.synchronizationPendings[0].status).toBe("accepted");
    });

    test("formulario de pendencia permite excluir com confirmacao", async ({ page }) => {
        const pageErrors = await bootstrapMockPage(page, "/pendencia-sincronizacao-form.html?id=1", buildSyncStore(), { preserveMockStoreOnNavigation: true });
        await assertNoPageErrors(pageErrors);
        await waitForWidget(page, "#syncPendingStatusInput", "kendoDropDownList");

        page.once("dialog", async (dialog) => {
            expect(dialog.message()).toContain("Confirma a exclusao");
            await dialog.accept();
        });

        await page.click("#deleteSynchronizationPendingFormButton");
        await expect(page).toHaveURL(/pendencias-sincronizacao\.html/);

        const store = await readMockStore(page);
        expect(store.synchronizationPendings).toHaveLength(0);
    });
});
