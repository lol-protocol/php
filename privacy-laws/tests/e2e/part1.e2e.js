import { after, test } from "node:test";
import assert from "node:assert/strict";
import { COMPARE_CRITERIA } from "../../app/lib/domain.js";
import { focused, newPage, shownCount } from "./browser.js";
import { app, skip, laws, TOTAL, url } from "./env.js";

after(() => app.close());

test("state is restored from the URL and junk parameters are ignored", { skip }, async () => {
  const { page, summary, problems } = await newPage(app.browser);
  await page.goto(url("q=data&region=americas&year=2018-2024&in=name"), { waitUntil: "networkidle" });
  assert.match(await summary(), new RegExp(`of ${TOTAL} laws`));
  assert.equal(await page.inputValue("#q"), "data");
  assert.ok(await page.locator('input[name="region"][value="americas"]').isChecked());
  assert.equal(await page.inputValue('[name="year-from"]'), "2018");
  assert.equal(await page.inputValue("#scope"), "name");

  await page.goto(url("region=bogus&country=zz&year=abc"), { waitUntil: "networkidle" });
  assert.ok((await summary()).startsWith(`${TOTAL} of ${TOTAL}`), await summary());
  assert.deepEqual(problems, []);
  await page.context().close();
});

test("comparison needs two countries; select-all and empty state behave", { skip }, async () => {
  const { page, summary, dialogs, problems } = await newPage(app.browser);
  await page.goto(url(), { waitUntil: "networkidle" });
  const boxes = page.locator('#lawsTableBody input[type="checkbox"]');

  await boxes.nth(0).check();
  await page.click("#compareBtn");
  assert.equal(dialogs.length, 1);
  assert.match(dialogs[0], /at least 2 different countries/);

  await boxes.nth(5).check();
  assert.match(await page.locator("#compareBtn").textContent(), /\(2\)/);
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
  assert.equal(await focused(page), "BUTTON#compareBtn", "closing the comparison returns focus to its button");

  await page.check("#selectAll");
  assert.equal(await page.locator("#lawsTableBody input:checked").count(), TOTAL);
  assert.match(await page.locator("#compareBtn").textContent(), new RegExp(`\\(${TOTAL}\\)`));
  await boxes.nth(0).uncheck();
  assert.ok(await page.locator("#selectAll").evaluate((e) => e.indeterminate));
  await page.click("#clearBtn");

  await boxes.nth(0).check();
  await page.fill("#q", "zzzz-nothing");
  await page.waitForTimeout(300);
  assert.ok(await page.locator("#emptyState").isVisible());
  assert.ok(!(await page.locator("#tableWrap").isVisible()));
  assert.doesNotMatch(await page.locator("#compareBtn").textContent(), /\(/, "a hidden selection is dropped");
  assert.equal(shownCount(await summary()), 0);
  assert.deepEqual(problems, []);
  await page.context().close();
});

test("HTML typed into the search box stays inert", { skip }, async () => {
  const { page } = await newPage(app.browser);
  await page.goto(url(), { waitUntil: "networkidle" });
  await page.fill("#q", '<img src=x onerror="window.__xss=1"> "unterminated');
  await page.waitForTimeout(300);
  assert.equal(await page.evaluate(() => window.__xss), undefined);
  assert.equal(await page.locator("#lawsTableBody img").count(), 0);
  await page.context().close();
});
