import { after, test } from "node:test";
import assert from "node:assert/strict";
import { newPage, settle, downloadExport } from "./browser.js";
import { app, skip, url } from "./env.js";

after(() => app.close());

test("the comparison links each value to its source, and the export can include sources and history", { skip }, async () => {
  const { page } = await newPage(app.browser);
  await settle(page, url());
  await page.locator('#lawsTableBody input[aria-label^="Select: Uganda"]').check();
  await page.locator('#lawsTableBody input[aria-label^="Select: Kenya"]').check();
  await page.click("#compareBtn");
  assert.ok((await page.locator("#comparisonResults a.field-source").count()) >= 1, "at least one value shows its source");
  await page.click("#closeComparison");

  await page.check('input[name="region"][value="middle_east_africa"]');
  await page.check("#exportExtra");
  const { text } = await downloadExport(page);
  assert.match(text.split("\n")[0], /,field_sources,change_history$/);
  assert.match(text, /: https?:\/\//);
  await page.context().close();
});
