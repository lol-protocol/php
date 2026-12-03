import { after, test } from "node:test";
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { newPage } from "./browser.js";
import { app, skip, count, url } from "./env.js";

after(() => app.close());

test("the comparison links each value to its source, and the export can include sources and history", { skip }, async () => {
  const { page } = await newPage(app.browser);
  await page.goto(url(), { waitUntil: "networkidle" });
  await page.locator('#lawsTableBody input[aria-label^="Select: Uganda"]').check();
  await page.locator('#lawsTableBody input[aria-label^="Select: Kenya"]').check();
  await page.click("#compareBtn");
  assert.ok((await page.locator("#comparisonResults a.field-source").count()) >= 1, "at least one value shows its source");
  await page.click("#closeComparison");

  await page.check('input[name="region"][value="middle_east_africa"]');
  await page.check("#exportExtra");
  const [download] = await Promise.all([page.waitForEvent("download"), page.click("#exportBtn")]);
  const text = readFileSync(await download.path(), "utf-8").replace(/^﻿/, "");
  assert.match(text.split("\n")[0], /,field_sources,change_history$/);
  assert.match(text, /: https?:\/\//);
  await page.context().close();
});
