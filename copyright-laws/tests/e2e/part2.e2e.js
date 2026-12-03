import { after, test } from "node:test";
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { join } from "node:path";
import { COMPARE_CRITERIA } from "../../app/lib/domain.js";
import { focused, newPage, shownCount } from "./browser.js";
import { app, skip, rows, N, J, PTYPES, count, url } from "./env.js";

after(() => app.close());

test("state is restored from the URL and junk parameters are ignored", { skip }, async () => {
  const { page, summary } = await newPage(app.browser);
  await page.goto(url("treaty=Berne,WCT&term=life-70&region=europe&in=name&q=ger"), { waitUntil: "networkidle" });
  assert.equal(await page.locator('input[name="treaty"]:checked').count(), 2);
  assert.equal(await page.inputValue("#scope"), "name");
  assert.equal(await page.inputValue("#q"), "ger");
  assert.ok(!(await summary()).startsWith(`${N} of`));
  await page.goto(url("treaty=Bogus&term=life-9&region=mars"), { waitUntil: "networkidle" });
  assert.ok((await summary()).startsWith(`${N} of ${N}`), await summary());
  await page.context().close();
});

test("comparison, focus return and export of the filtered rows", { skip }, async () => {
  const { page, summary } = await newPage(app.browser);
  await page.goto(url(), { waitUntil: "networkidle" });
  await page.locator('#lawsTableBody input[type="checkbox"]').nth(1).check();
  await page.locator('#lawsTableBody input[type="checkbox"]').nth(2).check();
  await page.click("#compareBtn");
  assert.equal(await page.locator("#comparisonResults thead th").count(), 3);
  // Criteria where every selected law is empty are left out; the rest are marked as differing or not.
  const rowsShown = await page.locator("#comparisonResults tbody tr").count();
  assert.ok(rowsShown >= 3 && rowsShown <= COMPARE_CRITERIA.length, `${rowsShown} rows`);
  const differing = await page.locator("#comparisonResults tbody tr.is-diff").count();
  assert.ok(differing > 0);
  await page.check("#onlyDiff");
  assert.equal(await page.locator("#comparisonResults tbody tr:visible").count(), differing, "only the rows that differ stay visible");
  await page.uncheck("#onlyDiff");
  await page.locator("#closeComparison").focus();
  await page.keyboard.press("Enter");
  assert.equal(await focused(page), "BUTTON#compareBtn");

  await page.check('input[name="treaty"][value="Berne"]');
  await page.check('input[name="term"][value="life-100"]');
  const [download] = await Promise.all([page.waitForEvent("download"), page.click("#exportBtn")]);
  const lines = readFileSync(await download.path(), "utf-8").replace(/^﻿/, "").trim().split("\n");
  assert.ok(lines[0].startsWith("country_code,country_name,region,law_name"));
  assert.equal(lines.length - 1, shownCount(await summary()));
  assert.ok(lines.slice(1).every((l) => /life \+ 100 years/i.test(l)));
  await page.context().close();
});

test("chips and the country card keep keyboard focus", { skip }, async () => {
  const { page } = await newPage(app.browser);
  await page.goto(url("region=europe&term=life-70"), { waitUntil: "networkidle" });
  await page.locator('#chips [data-chip="0"]').focus();
  await page.keyboard.press("Enter");
  assert.equal(await focused(page), "BUTTON[chip 0]");
  await page.keyboard.press("Enter");
  assert.equal(await focused(page), "INPUT#q");
  assert.equal(await page.locator("#filterCount").evaluate((el) => getComputedStyle(el).display), "none");

  await page.locator("#lawsTableBody .link-button").first().focus();
  await page.keyboard.press("Enter");
  assert.equal(await focused(page), "SECTION#countryCard");
  await page.context().close();
});

test("languages: Portuguese plurals and German labels", { skip }, async () => {
  const { page, summary, problems } = await newPage(app.browser);
  await page.goto(url(), { waitUntil: "networkidle" });
  await page.selectOption("#languageSelect", "por");
  await page.waitForTimeout(150);
  assert.equal(await page.locator(".viz-title").textContent(), "Leis por prazo de proteção");
  assert.equal((await page.locator("#facets legend").allTextContents()).join("|"), `Região|Tratados|Prazo de proteção|Situação dos dados|Requer atenção${PTYPES > 1 ? "|Tipo de proteção" : ""}`);
  assert.equal(await page.locator('label.check:has(input[value="Berne"])').getAttribute("title"), "Convenção de Berna");
  assert.equal(await summary(), `${N} de ${N} leis · ${J} jurisdições`);
  await page.selectOption("#languageSelect", "deu");
  assert.equal(await page.locator("#searchBtn").textContent(), "Suchen");
  assert.equal(await page.evaluate(() => document.documentElement.lang), "de");
  assert.deepEqual(problems, []);
  await page.context().close();
});

test("on small screens secondary columns give way and the treaties column stays", { skip }, async () => {
  const { page } = await newPage(app.browser, { viewport: { width: 600, height: 900 } });
  await page.goto(url(), { waitUntil: "networkidle" });
  const headers = await page.locator("#lawsTable thead th").evaluateAll((ths) =>
    ths.filter((th) => getComputedStyle(th).display !== "none").map((th) => th.textContent.trim())
  );
  assert.ok(!headers.includes("Author rights") && headers.includes("Treaties"), headers.join(" | "));
  const cells = await page.locator("#lawsTableBody tr").first().locator("td").evaluateAll((tds) => tds.filter((td) => getComputedStyle(td).display !== "none").length);
  assert.equal(cells, headers.length);
  await page.context().close();
});
