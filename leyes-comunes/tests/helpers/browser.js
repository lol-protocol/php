// Shared set-up for the browser tests: a PHP server for a module and a Chromium from Playwright.
// Without PHP, Playwright or a browser the tests are skipped, unless E2E_REQUIRED is set (CI).
import { after, test } from "node:test";
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { createRequire } from "node:module";
import { join } from "node:path";
import { hasPhp, startPhpServer } from "./php-server.js";

/** A fresh page that records console errors, page errors and dialogs (dialogs are dismissed). */
export async function newPage(browser, options = {}) {
  const context = await browser.newContext({ viewport: { width: 1280, height: 900 }, locale: "en-US", acceptDownloads: true, ...options });
  const page = await context.newPage();
  const problems = [];
  const dialogs = [];
  page.on("console", (message) => {
    if (["error", "warning"].includes(message.type())) problems.push(`[${message.type()}] ${message.text()}`);
  });
  page.on("pageerror", (error) => problems.push(`[pageerror] ${error.message}`));
  page.on("dialog", async (dialog) => {
    dialogs.push(dialog.message());
    await dialog.dismiss();
  });
  return { page, context, problems, dialogs, summary: () => page.locator("#resultsSummary").textContent() };
}

/** A test on a page of its own: `body` gets what newPage() gives. Any console or page error fails it, and the page is always closed. */
export function pageTest(app, name, body, options) {
  test(name, { skip: app.skip }, async () => {
    const view = await newPage(app.browser, options);
    try {
      await body(view);
      assert.deepEqual(view.problems, []);
    } finally {
      await view.context.close();
    }
  });
}

/** openApp() and axeViolations() of the module in `root`: Playwright and axe-core come from its node_modules. */
export function createBrowserEnv(root) {
  const require = createRequire(join(root, "package.json"));

  async function launch() {
    if (!hasPhp) return { reason: "php is not installed" };
    let chromium;
    try {
      ({ chromium } = require("playwright"));
    } catch {
      return { reason: "playwright is not installed (run npm install)" };
    }
    try {
      const options = process.env.CHROMIUM_PATH ? { executablePath: process.env.CHROMIUM_PATH } : {};
      return { browser: await chromium.launch(options) };
    } catch (error) {
      return { reason: `Chromium could not start (npx playwright install chromium): ${error.message.split("\n")[0]}` };
    }
  }

  /**
   * The app in a browser, closed after the last test of the file.
   * @returns {Promise<{skip: string|false, browser?: import("playwright").Browser, base?: string}>}
   */
  async function openApp() {
    const { browser, reason } = await launch();
    if (!browser) {
      if (process.env.E2E_REQUIRED) throw new Error(`browser tests are required but cannot run: ${reason}`);
      return { skip: reason };
    }
    const server = await startPhpServer(root);
    after(async () => {
      await browser.close();
      await server.stop();
    });
    return { skip: false, browser, base: `${server.url}/app/index.html` };
  }

  let axeSource;
  /** axe-core violations on the current page, as "rule: selector | selector" strings. */
  async function axeViolations(page) {
    axeSource ??= readFileSync(require.resolve("axe-core/axe.min.js"), "utf-8");
    await page.mouse.move(0, 0);
    await page.waitForTimeout(450); // let hover transitions settle, or contrast is measured mid-fade
    await page.addScriptTag({ content: axeSource });
    return page.evaluate(async () =>
      // eslint-disable-next-line no-undef
      (await axe.run(document, { resultTypes: ["violations"] })).violations.map(
        (v) => `${v.id}: ${v.nodes.map((n) => n.target.join(" ")).join(" | ")}`
      )
    );
  }

  return { root, openApp, axeViolations };
}
