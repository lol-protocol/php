import { after, test } from "node:test";
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { newPage } from "./browser.js";
import { app, skip, url } from "./env.js";

after(() => app.close());

test("the card shows how complete a record is; the list of recent changes opens a country", { skip }, async () => {
  const { page, summary } = await newPage(app.browser);
  await page.goto(url("country=cl"), { waitUntil: "networkidle" });
  const filled = await page.locator("#countryCard .card-grid > div", { hasText: "Completeness" }).locator("dd").textContent();
  assert.match(filled, /^\d+ of \d+ fields filled \(\d+%\) · \d+ with a source$/);

  await page.goto(url("region=europe"), { waitUntil: "networkidle" });
  const news = page.locator("#newsSection");
  assert.equal(await news.isVisible(), true);
  await news.locator("summary").click();
  const items = await news.locator("#newsList li").count();
  assert.ok(items >= 2 && items <= 16, `${items} items`);
  const dates = await news.locator("#newsList li > time:first-of-type").evaluateAll((els) => els.map((el) => el.getAttribute("datetime")));
  assert.deepEqual([...dates].sort().reverse(), dates, "newest first");
  const first = news.locator("#newsList [data-news-country]").first();
  const name = (await first.textContent()).trim();
  await first.click();
  assert.match(await page.locator("#countryCard h2").textContent(), new RegExp(name));
  assert.ok((await summary()).startsWith("1 of") || /^\d+ of/.test(await summary()));
  await page.context().close();
});

test("the comparison links each value to its source, and the export can include sources and history", { skip }, async () => {
  const { page } = await newPage(app.browser);
  await page.goto(url(), { waitUntil: "networkidle" });
  await page.locator('#lawsTableBody input[aria-label^="Select: Chile"]').check();
  await page.locator('#lawsTableBody input[aria-label^="Select: Brazil"]').check();
  await page.click("#compareBtn");
  assert.ok((await page.locator("#comparisonResults a.field-source").count()) >= 1, "at least one value shows its source");
  await page.click("#closeComparison");

  await page.check('input[name="region"][value="americas"]');
  await page.check("#exportExtra");
  const [download] = await Promise.all([page.waitForEvent("download"), page.click("#exportBtn")]);
  const text = readFileSync(await download.path(), "utf-8").replace(/^﻿/, "");
  const header = text.split("\n")[0];
  assert.match(header, /,field_sources,change_history$/);
  assert.match(text, /penalties_range: https?:\/\//);
  await page.context().close();
});
