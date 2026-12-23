import assert from "node:assert/strict";
import { assertShown, downloadExport, focused, pageTest, search, settle, shownCount } from "./browser.js";
import { app, laws, TOTAL, url } from "./env.js";

pageTest(app, "country card: opened from the table, focusable, with working downloads", async ({ page, context }) => {
  await settle(page, url());
  await page.locator('#lawsTableBody [data-country="us"]').first().focus();
  await page.keyboard.press("Enter");
  await page.waitForTimeout(300);
  assert.equal(await focused(page), "SECTION#countryCard");
  assert.match(await page.locator("#countryCard h2").textContent(), /United States/);
  const usCount = laws.filter((l) => l.tld === "us").length;
  await assertShown(page, usCount, TOTAL);
  assert.match((await page.locator("#countryCard dd").allTextContents()).join("|"), /countries\/built\/us\//);
  assert.ok(page.url().includes("country=us"));

  const href = await page.locator('#countryCard a[href$="laws.json"]').getAttribute("href");
  const response = await context.request.get(href);
  assert.ok(response.ok());
  assert.equal((await response.json()).length, usCount);

  await page.click(".chip button");
  await assertShown(page, TOTAL, TOTAL);
});

pageTest(app, "export holds exactly the filtered rows, with a BOM and quoted commas", async ({ page, summary }) => {
  await settle(page, url());
  await search(page, "gdpr");
  const { raw: csv, text } = await downloadExport(page);
  const lines = text.trim().split("\n");
  assert.ok(csv.startsWith("﻿"));
  assert.ok(lines[0].startsWith("country_code,country_name,region,law_name"));
  assert.equal(lines.length - 1, shownCount(await summary()));
  assert.ok(lines.some((l) => l.includes('"Lawful basis, consent, data subject rights"')));
});

pageTest(app, "language comes from the URL, switches live and stays in the URL", async ({ page, summary }) => {
  await settle(page, `${app.base}?lang=fra`);
  assert.equal(await page.locator("#searchBtn").textContent(), "Rechercher");
  assert.equal(await page.evaluate(() => document.documentElement.lang), "fr");
  assert.equal(await page.inputValue("#languageSelect"), "fra");

  await page.selectOption("#languageSelect", "deu");
  await search(page, "gdpr");
  assert.equal(await page.locator("#searchBtn").textContent(), "Suchen");
  assert.ok(page.url().includes("lang=deu"));
  assert.match(await summary(), /Gesetzen/);
  assert.equal(await page.locator(".viz-title").textContent(), "Inkrafttreten von Gesetzen pro Jahr");
  await page.check('input[name="region"][value="europe"]');
  assert.match(await page.locator(".chip").first().textContent(), /^Europa/);
});
