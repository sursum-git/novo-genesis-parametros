const { test, expect } = require("@playwright/test");
const { assertNoPageErrors, waitForAppReady } = require("./support/page-utils");

test.describe("Home", () => {
    test("carrega appbar e resumo sem buscar regras no modo API", async ({ page }) => {
        const pageErrors = [];
        const apiRequests = [];

        page.on("pageerror", (error) => {
            pageErrors.push(error);
        });
        page.on("request", (request) => {
            if (request.url().startsWith("http://127.0.0.1:8090/api/")) {
                apiRequests.push(request.url());
            }
        });

        await page.route("https://code.jquery.com/jquery-3.7.1.min.js", async (route) => {
            await route.fulfill({
                path: require.resolve("jquery/dist/jquery.min.js"),
                contentType: "application/javascript",
            });
        });
        await page.route(/http:\/\/127\.0\.0\.1:8090\/api\/.*/, async (route) => {
            const url = route.request().url();
            let member = [];

            if (url.includes("/parameter_groups")) {
                member = [
                    { "@id": "/api/parameter_groups/1", id: 1, code: "FISCAL", name: "Fiscal" },
                    { "@id": "/api/parameter_groups/2", id: 2, code: "CADASTRAL", name: "Cadastral" },
                ];
            } else if (url.includes("/parameters")) {
                member = [
                    { "@id": "/api/parameters/1", id: 1, code: "ICMS", name: "ICMS", parameterGroup: "/api/parameter_groups/1", groupName: "Fiscal", deactivationDate: null },
                    { "@id": "/api/parameters/2", id: 2, code: "IPI", name: "IPI", parameterGroup: "/api/parameter_groups/1", groupName: "Fiscal", deactivationDate: null },
                    { "@id": "/api/parameters/3", id: 3, code: "CLIENTE", name: "Cliente", parameterGroup: "/api/parameter_groups/2", groupName: "Cadastral", deactivationDate: "2020-01-01" },
                ];
            } else if (url.includes("/tenant_provider/tenants")) {
                member = [
                    { "@id": "/api/system_tenants/1", id: 1, customCode: "CLIENTE_001", name: "Cliente 001", siStatus: "active" },
                ];
            } else if (url.includes("/subscribers")) {
                member = [
                    { "@id": "/api/subscribers/1", id: 1, code: "CLIENTE_001", name: "Cliente 001", active: true },
                ];
            }

            await route.fulfill({
                status: 200,
                contentType: "application/ld+json",
                body: JSON.stringify({ member, totalItems: member.length }),
            });
        });

        await page.goto("/?api=1&baseUrl=http://127.0.0.1:8090/api", { waitUntil: "networkidle" });
        await waitForAppReady(page);

        await expect(page.locator("#appGlobalLoadingOverlay")).toBeHidden();
        await expect(page.locator(".home-appbar")).toBeVisible();
        await expect(page.locator("#parameterGroupSummary .parameter-summary-card")).toHaveCount(2);
        await expect(page.locator("#parameterGroupSummary")).toContainText("Fiscal");
        await expect(page.locator("#parameterGroupSummary")).toContainText("2");
        await expect(page.locator("#parameterGroupSummary")).toContainText("Cadastral");
        await expect(page.locator("main .shortcut-card")).toHaveCount(0);
        expect(apiRequests.some((url) => url.includes("/decision_rules"))).toBe(false);
        expect(apiRequests).toEqual(expect.arrayContaining([
            expect.stringContaining("/api/parameter_groups"),
            expect.stringContaining("/api/parameters"),
            expect.stringContaining("/api/tenant_provider/tenants"),
            expect.stringContaining("/api/subscribers"),
        ]));
        await assertNoPageErrors(pageErrors);
    });
});
