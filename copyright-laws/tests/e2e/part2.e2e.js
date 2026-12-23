import { after, test } from "node:test";
import assert from "node:assert/strict";
import { COMPARE_CRITERIA } from "../../app/lib/domain.js";
import { checkComparison } from "../../../leyes-comunes/tests/e2e-records.js";
import { focused, newPage, shownCount, settle, downloadExport } from "./browser.js";
import { app, skip, rows, N, J, PTYPES, url } from "./env.js";

after(() => app.close());

test("state is restored from the URL and junk parameters are ignored", { skip }, async () => {
  const { page, summary } = await newPage(app.browser);
  await settle(page, url("treaty=Berne,WCT&term=life-70&region=europe&in=name&q=ger"));
  assert.equal(await page.locator('input[name="treaty"]:checked').count(), 2);
  assert.equal(await page.inputValue("#scope"), "name");
  assert.equal(await page.inputValue("#q"), "ger");
  assert.ok(!(await summary()).startsWith(`${N} of`));
  await settle(page, url("treaty=Bogus&term=life-9&region=mars"));
  assert.ok((await summary()).startsWith(`${N} of ${N}`), await summary());
  await page.context().close();
});

test("comparison, focus return and export of the filtered rows", { skip }, async () => {
  const { page, summary } = await newPage(app.browser);
  await settle(page, url());
  await page.locator('#lawsTableBody input[type="checkbox"]').nth(1).check();
  await page.locator('#lawsTableBody input[type="checkbox"]').nth(2).check();
  await page.click("#compareBtn");
  await checkComparison(page, COMPARE_CRITERIA);

  await page.check('input[name="treaty"][value="Berne"]');
  await page.check('input[name="term"][value="life-100"]');
  const lines = (await downloadExport(page)).text.trim().split("\n");
  assert.ok(lines[0].startsWith("country_code,country_name,region,law_name"));
  assert.equal(lines.length - 1, shownCount(await summary()));
  assert.ok(lines.slice(1).every((l) => /life \+ 100 years/i.test(l)));
  await page.context().close();
});

test("opening a country from the table moves the focus to its card", { skip }, async () => {
  const { page } = await newPage(app.browser);
  await settle(page, url("region=europe&term=life-70"));
  await page.locator("#lawsTableBody .link-button").first().focus();
  await page.keyboard.press("Enter");
  assert.equal(await focused(page), "SECTION#countryCard");
  await page.context().close();
});

test("languages: Portuguese plurals and German labels", { skip }, async () => {
  const { page, summary, problems } = await newPage(app.browser);
  await settle(page, url());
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
