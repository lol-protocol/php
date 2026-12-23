import assert from "node:assert/strict";
import { COMPARE_CRITERIA } from "../../app/lib/domain.js";
import { checkComparison } from "../../../leyes-comunes/tests/e2e-records.js";
import { assertShown, pageTest, search, settle, shownCount } from "./browser.js";
import { app, TOTAL, url } from "./env.js";

pageTest(app, "state is restored from the URL and junk parameters are ignored", async ({ page, summary }) => {
  await settle(page, url("q=data&region=americas&year=2018-2024&in=name"));
  assert.match(await summary(), new RegExp(`of ${TOTAL} laws`));
  assert.equal(await page.inputValue("#q"), "data");
  assert.ok(await page.locator('input[name="region"][value="americas"]').isChecked());
  assert.equal(await page.inputValue('[name="year-from"]'), "2018");
  assert.equal(await page.inputValue("#scope"), "name");

  await settle(page, url("region=bogus&country=zz&year=abc"));
  await assertShown(page, TOTAL, TOTAL);
});

pageTest(app, "comparison needs two countries; select-all and empty state behave", async ({ page, summary, dialogs }) => {
  await settle(page, url());
  const boxes = page.locator('#lawsTableBody input[type="checkbox"]');

  await boxes.nth(0).check();
  await page.click("#compareBtn");
  assert.equal(dialogs.length, 1);
  assert.match(dialogs[0], /at least 2 different countries/);

  await boxes.nth(5).check();
  assert.match(await page.locator("#compareBtn").textContent(), /\(2\)/);
  await page.click("#compareBtn");
  await checkComparison(page, COMPARE_CRITERIA);

  await page.check("#selectAll");
  assert.equal(await page.locator("#lawsTableBody input:checked").count(), TOTAL);
  assert.match(await page.locator("#compareBtn").textContent(), new RegExp(`\\(${TOTAL}\\)`));
  await boxes.nth(0).uncheck();
  assert.ok(await page.locator("#selectAll").evaluate((e) => e.indeterminate));
  await page.click("#clearBtn");

  await boxes.nth(0).check();
  await search(page, "zzzz-nothing");
  assert.ok(await page.locator("#emptyState").isVisible());
  assert.ok(!(await page.locator("#tableWrap").isVisible()));
  assert.doesNotMatch(await page.locator("#compareBtn").textContent(), /\(/, "a hidden selection is dropped");
  assert.equal(shownCount(await summary()), 0);
});

pageTest(app, "HTML typed into the search box stays inert", async ({ page }) => {
  await settle(page, url());
  await search(page, '<img src=x onerror="window.__xss=1"> "unterminated');
  assert.equal(await page.evaluate(() => window.__xss), undefined);
  assert.equal(await page.locator("#lawsTableBody img").count(), 0);
});
