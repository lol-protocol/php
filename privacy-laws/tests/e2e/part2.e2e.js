import { after, test } from "node:test";
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { join } from "node:path";
import { focused, newPage, shownCount } from "./browser.js";
import { app, skip, laws, TOTAL, url } from "./env.js";

after(() => app.close());

test("country card: opened from the table, focusable, with working downloads", { skip }, async () => {
  const { page, context, summary } = await newPage(app.browser);
  await page.goto(url(), { waitUntil: "networkidle" });
  await page.locator('#lawsTableBody [data-country="us"]').first().focus();
  await page.keyboard.press("Enter");
  await page.waitForTimeout(300);
  assert.equal(await focused(page), "SECTION#countryCard");
  assert.match(await page.locator("#countryCard h2").textContent(), /United States/);
  const usCount = laws.filter((l) => l.tld === "us").length;
  assert.ok((await summary()).startsWith(`${usCount} of ${TOTAL}`), await summary());
  assert.match((await page.locator("#countryCard dd").allTextContents()).join("|"), /countries\/us\//);
  assert.ok(page.url().includes("country=us"));

  const href = await page.locator('#countryCard a[href$="laws.json"]').getAttribute("href");
  const response = await context.request.get(href);
  assert.ok(response.ok());
  assert.equal((await response.json()).length, usCount);

  await page.click(".chip button");
  assert.ok((await summary()).startsWith(`${TOTAL} of ${TOTAL}`));
  await context.close();
});

test("chips: focus moves to the next chip, then to the search box", { skip }, async () => {
  const { page } = await newPage(app.browser);
  await page.goto(url("region=europe&year=2018-"), { waitUntil: "networkidle" });
  assert.notEqual(await page.locator("#filterCount").evaluate((el) => getComputedStyle(el).display), "none");
  await page.locator('#chips [data-chip="0"]').focus();
  await page.keyboard.press("Enter");
  assert.equal(await focused(page), "BUTTON[chip 0]");
  await page.keyboard.press("Enter");
  assert.equal(await focused(page), "INPUT#q");
  assert.equal(await page.locator("#filterCount").evaluate((el) => getComputedStyle(el).display), "none", "the empty badge is hidden");

  await page.goto(url("region=europe&year=2018-"), { waitUntil: "networkidle" });
  await page.locator("#chips [data-clear-filters]").focus();
  await page.keyboard.press("Enter");
  assert.equal(await focused(page), "INPUT#q");
  await page.context().close();
});

test("export holds exactly the filtered rows, with a BOM and quoted commas", { skip }, async () => {
  const { page, summary } = await newPage(app.browser);
  await page.goto(url(), { waitUntil: "networkidle" });
  await page.fill("#q", "gdpr");
  await page.waitForTimeout(300);
  const [download] = await Promise.all([page.waitForEvent("download"), page.click("#exportBtn")]);
  const csv = readFileSync(await download.path(), "utf-8");
  const lines = csv.replace(/^﻿/, "").trim().split("\n");
  assert.ok(csv.startsWith("﻿"));
  assert.ok(lines[0].startsWith("country_code,country_name,region,law_name"));
  assert.equal(lines.length - 1, shownCount(await summary()));
  assert.ok(lines.some((l) => l.includes('"Lawful basis, consent, data subject rights"')));
  await page.context().close();
});

test("language comes from the URL, switches live and stays in the URL", { skip }, async () => {
  const { page, summary, problems } = await newPage(app.browser);
  await page.goto(`${app.base}?lang=fra`, { waitUntil: "networkidle" });
  assert.equal(await page.locator("#searchBtn").textContent(), "Rechercher");
  assert.equal(await page.evaluate(() => document.documentElement.lang), "fr");
  assert.equal(await page.inputValue("#languageSelect"), "fra");

  await page.selectOption("#languageSelect", "deu");
  await page.fill("#q", "gdpr");
  await page.waitForTimeout(300);
  assert.equal(await page.locator("#searchBtn").textContent(), "Suchen");
  assert.ok(page.url().includes("lang=deu"));
  assert.match(await summary(), /Gesetzen/);
  assert.equal(await page.locator(".viz-title").textContent(), "Inkrafttreten von Gesetzen pro Jahr");
  await page.check('input[name="region"][value="europe"]');
  assert.match(await page.locator(".chip").first().textContent(), /^Europa/);
  assert.deepEqual(problems, []);
  await page.context().close();
});
