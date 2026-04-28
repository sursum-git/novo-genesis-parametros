const fs = require("fs");
const crypto = require("crypto");
const path = require("path");

const rootDir = path.resolve(__dirname, "..");
const frontendDir = path.join(rootDir, "frontend");
const distDir = path.join(rootDir, "dist");
const assetsDir = path.join(distDir, "assets");
const jqueryDistDir = path.join(rootDir, "node_modules", "jquery", "dist");

function listHtmlFiles() {
    return fs.readdirSync(frontendDir)
        .filter((fileName) => fileName.endsWith(".html"))
        .sort();
}

function listSourceFiles() {
    return [
        "frontend/styles.css",
        "frontend/kendo-license.js",
        "frontend/app.js",
        ...listHtmlFiles().map((fileName) => `frontend/${fileName}`),
    ];
}

function ensureFile(filePath) {
    if (!fs.existsSync(filePath)) {
        throw new Error(`Arquivo obrigatorio nao encontrado: ${filePath}`);
    }
}

function copyDir(source, target) {
    fs.mkdirSync(target, { recursive: true });

    for (const entry of fs.readdirSync(source, { withFileTypes: true })) {
        const sourcePath = path.join(source, entry.name);
        const targetPath = path.join(target, entry.name);

        if (entry.isDirectory()) {
            copyDir(sourcePath, targetPath);
        } else {
            fs.copyFileSync(sourcePath, targetPath);
        }
    }
}

function sha256(content) {
    return crypto.createHash("sha256").update(content).digest("hex");
}

function shortHash(content) {
    return sha256(content).slice(0, 12);
}

function readSourceHashes() {
    return Object.fromEntries(listSourceFiles().map((relativePath) => {
        const filePath = path.join(rootDir, relativePath);
        ensureFile(filePath);
        return [relativePath.replace(/\\/g, "/"), sha256(fs.readFileSync(filePath))];
    }));
}

function buildBundleContent(sources) {
    return sources
        .map((sourcePath) => {
            ensureFile(sourcePath);
            return [
                `/* ${path.relative(rootDir, sourcePath).replace(/\\/g, "/")} */`,
                fs.readFileSync(sourcePath, "utf8").trim(),
                "",
            ].join("\n");
        })
        .join("\n;\n");
}

function writeBundle(baseName, extension, sources) {
    const content = `${buildBundleContent(sources)}\n`;
    const hash = shortHash(content);
    const fileName = `${baseName}.${hash}.bundle.${extension}`;
    const relativePath = `assets/${fileName}`;

    fs.writeFileSync(path.join(assetsDir, fileName), content, "utf8");

    return {
        fileName,
        relativePath,
        hash,
        bytes: Buffer.byteLength(content, "utf8"),
    };
}

function transformHtml(html, buildInfo) {
    return html
        .replace(
            /<\/head>/,
            `    <meta name="app-build-hash" content="${buildInfo.buildHash}">\n    <meta name="app-build-generated-at" content="${buildInfo.generatedAt}">\n</head>`
        )
        .replace(
            /<script src="https:\/\/code\.jquery\.com\/jquery-3\.7\.1\.min\.js"><\/script>/g,
            '<script src="./vendor/jquery/jquery.min.js"></script>'
        )
        .replace(
            /<link rel="stylesheet" href="\.\/styles\.css">/g,
            `<link rel="stylesheet" href="./${buildInfo.assets.css.relativePath}">`
        )
        .replace(
            /\s*<script src="\.\/kendo-license\.js"><\/script>\s*<script src="\.\/app\.js"><\/script>/g,
            `\n    <script src="./${buildInfo.assets.js.relativePath}"></script>`
        );
}

function checkBuild() {
    const manifestPath = path.join(distDir, "build-manifest.json");
    if (!fs.existsSync(manifestPath)) {
        console.error("Build desatualizado: dist/build-manifest.json nao existe. Execute npm run build.");
        process.exitCode = 1;
        return;
    }

    const manifest = JSON.parse(fs.readFileSync(manifestPath, "utf8"));
    const currentSourceHashes = readSourceHashes();
    const currentBuildHash = shortHash(JSON.stringify(currentSourceHashes));
    const missingAssets = Object.values(manifest.assets || {})
        .map((asset) => asset && asset.relativePath)
        .filter(Boolean)
        .filter((relativePath) => !fs.existsSync(path.join(distDir, relativePath)));

    if (manifest.buildHash !== currentBuildHash) {
        console.error(`Build desatualizado: hash atual ${currentBuildHash}, hash do dist ${manifest.buildHash}. Execute npm run build.`);
        process.exitCode = 1;
        return;
    }

    if (missingAssets.length > 0) {
        console.error(`Build desatualizado: assets ausentes no dist: ${missingAssets.join(", ")}. Execute npm run build.`);
        process.exitCode = 1;
        return;
    }

    console.log(`Build atualizado: ${manifest.buildHash} gerado em ${manifest.generatedAt}`);
}

function build() {
    ensureFile(path.join(frontendDir, "app.js"));
    ensureFile(path.join(frontendDir, "styles.css"));
    ensureFile(path.join(frontendDir, "kendo-license.js"));
    ensureFile(path.join(jqueryDistDir, "jquery.min.js"));

    fs.rmSync(distDir, { recursive: true, force: true });
    fs.mkdirSync(assetsDir, { recursive: true });

    copyDir(path.join(frontendDir, "vendor"), path.join(distDir, "vendor"));
    fs.mkdirSync(path.join(distDir, "vendor", "jquery"), { recursive: true });
    fs.copyFileSync(path.join(jqueryDistDir, "jquery.min.js"), path.join(distDir, "vendor", "jquery", "jquery.min.js"));
    fs.copyFileSync(path.join(jqueryDistDir, "jquery.min.map"), path.join(distDir, "vendor", "jquery", "jquery.min.map"));

    const sourceHashes = readSourceHashes();
    const generatedAt = new Date().toISOString();
    const buildHash = shortHash(JSON.stringify(sourceHashes));

    const cssAsset = writeBundle("styles", "css", [
        path.join(frontendDir, "styles.css"),
    ]);

    const jsAsset = writeBundle("app", "js", [
        path.join(frontendDir, "kendo-license.js"),
        path.join(frontendDir, "app.js"),
    ]);

    const htmlFiles = listHtmlFiles();
    const buildInfo = {
        generatedAt,
        buildHash,
        entries: htmlFiles,
        assets: {
            css: cssAsset,
            js: jsAsset,
        },
        sourceHashes,
    };

    for (const fileName of htmlFiles) {
        const sourcePath = path.join(frontendDir, fileName);
        ensureFile(sourcePath);
        fs.writeFileSync(
            path.join(distDir, fileName),
            transformHtml(fs.readFileSync(sourcePath, "utf8"), buildInfo),
            "utf8"
        );
    }

    fs.writeFileSync(
        path.join(distDir, "build-manifest.json"),
        `${JSON.stringify(buildInfo, null, 2)}\n`,
        "utf8"
    );

    fs.writeFileSync(
        path.join(distDir, "build-info.txt"),
        [
            `Build hash: ${buildHash}`,
            `Gerado em: ${generatedAt}`,
            `JS: ${jsAsset.relativePath}`,
            `CSS: ${cssAsset.relativePath}`,
            "Para validar se esta atualizado, execute: npm run build:check",
            "",
        ].join("\n"),
        "utf8"
    );

    console.log(`Build gerado em ${distDir}`);
    console.log(`Build hash: ${buildHash}`);
    console.log(`JS: ${jsAsset.relativePath}`);
    console.log(`CSS: ${cssAsset.relativePath}`);
}

if (process.argv.includes("--check")) {
    checkBuild();
} else {
    build();
}
