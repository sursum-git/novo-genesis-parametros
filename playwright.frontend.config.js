const fs = require("fs");
const path = require("path");
const { defineConfig } = require("@playwright/test");

const frontendRoot = path.join(__dirname, "frontend");
const phpBinary = fs.existsSync("C:\\Users\\tasil\\php-8.4\\php.exe")
    ? '"C:\\Users\\tasil\\php-8.4\\php.exe"'
    : "php";

module.exports = defineConfig({
    testDir: path.join(__dirname, "tests", "frontend-e2e"),
    timeout: 60_000,
    expect: {
        timeout: 10_000,
    },
    fullyParallel: true,
    reporter: "list",
    use: {
        baseURL: "http://127.0.0.1:8088",
        headless: true,
        trace: "retain-on-failure",
        screenshot: "only-on-failure",
        video: "retain-on-failure",
    },
    webServer: {
        command: `${phpBinary} -S 127.0.0.1:8088 -t "${frontendRoot}"`,
        url: "http://127.0.0.1:8088/index.html",
        reuseExistingServer: true,
        timeout: 60_000,
    },
});
