const fs = require("fs/promises");
const path = require("path");
const { expect } = require("@playwright/test");

const RUNTIME_MODE_STORAGE_KEY = "decision-engine-runtime-mode";
const API_BASE_URL_STORAGE_KEY = "decision-engine-api-base-url";
const ACTIVE_PARAMETER_STORAGE_KEY = "decision-engine-active-parameter-id";
const MOCK_STORE_STORAGE_KEY = "decision-engine-mock-store-v2";

async function mockJQueryCdn(page) {
    const jqueryPath = path.join(__dirname, "..", "..", "..", "node_modules", "jquery", "dist", "jquery.min.js");
    const jqueryBody = await fs.readFile(jqueryPath, "utf8");

    await page.route("https://code.jquery.com/jquery-3.7.1.min.js", async (route) => {
        await route.fulfill({
            status: 200,
            contentType: "application/javascript",
            body: jqueryBody,
        });
    });
}

async function bootstrapMockPage(page, pathname, store, options = {}) {
    const pageErrors = [];
    page.on("pageerror", (error) => {
        pageErrors.push(error);
    });

    await mockJQueryCdn(page);
    await page.addInitScript(
        ({ runtimeModeKey, apiBaseUrlKey, activeParameterKey, mockStoreKey, seedStore, activeParameterId, preserveMockStoreOnNavigation }) => {
            window.localStorage.setItem(runtimeModeKey, "mock");
            window.localStorage.setItem(apiBaseUrlKey, "http://127.0.0.1:8090/api");
            if (!preserveMockStoreOnNavigation || !window.localStorage.getItem(mockStoreKey)) {
                window.localStorage.setItem(mockStoreKey, JSON.stringify(seedStore));
            }
            if (activeParameterId == null) {
                window.localStorage.removeItem(activeParameterKey);
            } else {
                window.localStorage.setItem(activeParameterKey, String(activeParameterId));
            }
        },
        {
            runtimeModeKey: RUNTIME_MODE_STORAGE_KEY,
            apiBaseUrlKey: API_BASE_URL_STORAGE_KEY,
            activeParameterKey: ACTIVE_PARAMETER_STORAGE_KEY,
            mockStoreKey: MOCK_STORE_STORAGE_KEY,
            seedStore: store,
            activeParameterId: options.activeParameterId ?? null,
            preserveMockStoreOnNavigation: options.preserveMockStoreOnNavigation === true,
        }
    );

    await page.goto(`${pathname}${pathname.includes("?") ? "&" : "?"}api=0`, { waitUntil: "networkidle" });
    await waitForAppReady(page);

    return pageErrors;
}

async function waitForAppReady(page) {
    await page.waitForFunction(() => {
        if (!window.jQuery || !window.jQuery("#notification").data("kendoNotification")) {
            return false;
        }

        const pageName = document.body ? document.body.getAttribute("data-page") : "";
        if (document.querySelector("#parameterSelector") && !window.jQuery("#parameterSelector").data("kendoDropDownList")) {
            return false;
        }

        if (document.querySelector("#generalCrudForm")) {
            return Boolean(document.querySelector("#generalCrudFormFields .editor-field"));
        }

        if (pageName === "rule-form") {
            return Boolean(
                window.jQuery("#ruleNameInput").data("kendoTextBox")
                    && window.jQuery("#ruleOutcomeInput").data("kendoDropDownList")
            );
        }

        return true;
    });
}

async function assertNoPageErrors(pageErrors) {
    expect(pageErrors.map((error) => error.message)).toEqual([]);
}

async function selectActiveParameter(page, parameterId) {
    await page.evaluate((nextParameterId) => {
        const widget = window.jQuery("#parameterSelector").data("kendoDropDownList");
        widget.value(String(nextParameterId));
        widget.trigger("change");
    }, parameterId);
}

async function openWorkspaceTab(page, tabLabel) {
    const tab = page.locator("#workspaceTabStrip > ul > li", { hasText: tabLabel });
    if (await tab.count()) {
        await tab.click();
        return;
    }

    const pageByLabel = {
        Condicoes: "/condicoes.html?api=0",
        Resultados: "/campos-resultado.html?api=0",
        Validacoes: "/validacoes.html?api=0",
        Regras: "/regras.html?api=0",
        Avaliacao: "/avaliacao.html?api=0",
        Integracao: "/integracao.html?api=0",
    };

    const target = pageByLabel[tabLabel];
    if (!target) {
        throw new Error(`Aba ou pagina nao mapeada: ${tabLabel}`);
    }

    await page.goto(target, { waitUntil: "networkidle" });
    await waitForAppReady(page);
}

async function getGenericEditorDropdownOptions(page, fieldLabel) {
    return page.evaluate((label) => {
        const fields = Array.from(document.querySelectorAll("#genericEditorWindow .editor-field"));
        const field = fields.find((element) => {
            const caption = element.querySelector("span");
            return caption && caption.textContent.trim() === label;
        });

        if (!field) {
            return [];
        }

        const input = field.querySelector("input");
        if (!input) {
            return [];
        }

        const widget = window.jQuery(input).data("kendoDropDownList");
        if (!widget) {
            return [];
        }

        return widget.dataSource.data().toJSON().map((item) => item.label || item.name || item.text || item.value);
    }, fieldLabel);
}

async function setGenericEditorDropdownValue(page, fieldLabel, value) {
    await page.evaluate(({ label, nextValue }) => {
        const fields = Array.from(document.querySelectorAll("#genericEditorWindow .editor-field"));
        const field = fields.find((element) => {
            const caption = element.querySelector("span");
            return caption && caption.textContent.trim() === label;
        });

        if (!field) {
            throw new Error(`Campo nao encontrado no editor generico: ${label}`);
        }

        const input = field.querySelector("input");
        const widget = input ? window.jQuery(input).data("kendoDropDownList") : null;
        if (!widget) {
            throw new Error(`Widget DropDownList nao encontrado para o campo: ${label}`);
        }

        widget.value(String(nextValue));
        widget.trigger("change");
    }, { label: fieldLabel, nextValue: value });
}

async function setRuleEditorTextValue(page, selector, value) {
    await page.evaluate(({ inputSelector, nextValue }) => {
        const widget = window.jQuery(inputSelector).data("kendoTextBox");
        if (!widget) {
            throw new Error(`TextBox nao encontrado em ${inputSelector}`);
        }

        widget.value(nextValue);
        window.jQuery(inputSelector).trigger("change");
    }, { inputSelector: selector, nextValue: value });
}

async function setRuleEditorDropDownValue(page, selector, value) {
    await page.evaluate(({ inputSelector, nextValue }) => {
        const widget = window.jQuery(inputSelector).data("kendoDropDownList");
        if (!widget) {
            throw new Error(`DropDownList nao encontrado em ${inputSelector}`);
        }

        widget.value(String(nextValue));
        widget.trigger("change");
    }, { inputSelector: selector, nextValue: value });
}

async function setFirstClauseCondition(page, conditionId) {
    await page.evaluate((nextConditionId) => {
        const row = window.jQuery("#ruleClausesContainer .clause-row").first();
        const widget = row.data("conditionWidget");
        if (!widget) {
            throw new Error("Primeira clausula nao encontrada.");
        }

        widget.value(String(nextConditionId));
        widget.trigger("change");
    }, conditionId);
}

async function setGenericEditorTextValue(page, fieldName, value, prefix = "generic-editor-") {
    await page.evaluate(({ nextFieldName, nextValue, inputPrefix }) => {
        const selector = `#${inputPrefix}${nextFieldName}`;
        const widget = window.jQuery(selector).data("kendoTextBox") || window.jQuery(selector).data("kendoTextArea");
        if (!widget) {
            throw new Error(`Widget de texto nao encontrado em ${selector}`);
        }

        widget.value(nextValue);
        window.jQuery(selector).trigger("change");
    }, { nextFieldName: fieldName, nextValue: value, inputPrefix: prefix });
}

async function setGenericEditorNumericValue(page, fieldName, value, prefix = "generic-editor-") {
    await page.evaluate(({ nextFieldName, nextValue, inputPrefix }) => {
        const selector = `#${inputPrefix}${nextFieldName}`;
        const widget = window.jQuery(selector).data("kendoNumericTextBox");
        if (!widget) {
            throw new Error(`Widget numerico nao encontrado em ${selector}`);
        }

        widget.value(nextValue);
        window.jQuery(selector).trigger("change");
    }, { nextFieldName: fieldName, nextValue: value, inputPrefix: prefix });
}

async function setGenericEditorDropDownValue(page, fieldName, value, prefix = "generic-editor-") {
    await page.evaluate(({ nextFieldName, nextValue, inputPrefix }) => {
        const selector = `#${inputPrefix}${nextFieldName}`;
        const widget = window.jQuery(selector).data("kendoDropDownList");
        if (!widget) {
            throw new Error(`DropDownList nao encontrado em ${selector}`);
        }

        widget.value(String(nextValue));
        widget.trigger("change");
    }, { nextFieldName: fieldName, nextValue: value, inputPrefix: prefix });
}

async function selectGridRowByText(page, gridSelector, text) {
    const row = page.locator(`${gridSelector} tbody tr`, { hasText: text }).first();
    await row.click();
}

async function readMockStore(page) {
    return page.evaluate(() => JSON.parse(window.localStorage.getItem("decision-engine-mock-store-v2") || "{}"));
}

module.exports = {
    assertNoPageErrors,
    bootstrapMockPage,
    getGenericEditorDropdownOptions,
    openWorkspaceTab,
    readMockStore,
    selectActiveParameter,
    selectGridRowByText,
    setFirstClauseCondition,
    setGenericEditorDropDownValue,
    setGenericEditorNumericValue,
    setGenericEditorTextValue,
    setGenericEditorDropdownValue,
    setRuleEditorDropDownValue,
    setRuleEditorTextValue,
    waitForAppReady,
};
