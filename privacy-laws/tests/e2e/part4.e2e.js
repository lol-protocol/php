import { after, test } from "node:test";
import assert from "node:assert/strict";
import { join } from "node:path";
import { newPage } from "./browser.js";
import { app, skip, laws, TOTAL, url } from "./env.js";

after(() => app.close());

test("data status: a facet, a low-confidence badge and the details on the card", { skip }, async () => {
  const { page, summary } = await newPage(app.browser);
  await page.goto(url(), { waitUntil: "networkidle" });
  if (!(await page.evaluate(() => document.querySelector("#advanced").open))) await page.click("#advanced summary");
  await page.check('input[name="source"][value="researched"]');
  await page.waitForTimeout(250);
  const researched = laws.filter((l) => l.data_status === "researched");
  assert.ok((await summary()).startsWith(`${researched.length} of ${TOTAL}`), await summary());
  assert.match(await page.locator(".chip").first().textContent(), /^Status: Web research/);

  const low = laws.find((l) => l.confidence === "low");
  await page.goto(url(`country=${low.tld}`), { waitUntil: "networkidle" });
  assert.match(await page.locator("#lawsTableBody").textContent(), /Low confidence/);
  const card = await page.locator("#countryCard .card-grid > div", { hasText: "Data status" }).locator("dd").textContent();
  assert.match(card, /Web research \(secondary sources\) · low confidence · checked/);
  await page.context().close();
});

test("the card lists every field with its source, upcoming changes and the change history", { skip }, async () => {
  const { page, problems } = await newPage(app.browser);
  // A row whose pending date is still ahead (a fixed row would flip to "needs updating" the day its date passes).
  const today = new Date().toISOString().slice(0, 10);
  const upcoming = laws.find((l) => l.pending_change && l.pending_date > today);
  const card = page.locator("#countryCard");
  if (upcoming) {
    await page.goto(url(`country=${upcoming.tld}`), { waitUntil: "networkidle" });
    const pendingText = await card.locator(".card-pending").first().textContent();
    assert.ok(pendingText.startsWith("Upcoming change · ") && pendingText.includes(upcoming.pending_change.slice(0, 30)), pendingText);
    assert.match(pendingText, /\(expected from /);
    assert.match(await page.locator("#lawsTableBody").textContent(), /Change pending/);
  }
  await page.goto(url("country=cl"), { waitUntil: "networkidle" });
  const details = card.locator("details.law-details");
  assert.equal(await details.count(), 1);
  assert.equal(await details.evaluate((el) => el.open), true, "a single law is shown expanded");
  const penalties = details.locator(".detail-grid > div", { hasText: "Penalties" });
  assert.match(await penalties.locator("dd").textContent(), /20,000 UTM/);
  const source = penalties.locator("a.field-source");
  assert.match(await source.getAttribute("aria-label"), /^Source: .+ · (high|medium|low) confidence · checked /);
  assert.equal(await source.getAttribute("rel"), "noopener noreferrer");
  assert.match(await details.locator(".history").textContent(), /\(was: .+\).*… and \d+ earlier changes?/);

  // Two laws: both collapsed, each with its own record.
  await page.goto(url("country=us"), { waitUntil: "networkidle" });
  assert.equal(await card.locator("details.law-details").count(), laws.filter((l) => l.tld === "us").length);
  assert.equal(await card.locator("details.law-details[open]").count(), 0);
  await card.locator("details.law-details summary").first().click();
  assert.ok((await card.locator("details.law-details[open] .detail-grid > div").count()) >= 8);
  assert.deepEqual(problems, []);
  await page.context().close();
});

test("rows that need attention have their own filter, and the URL keeps it", { skip }, async () => {
  const { page, summary, problems } = await newPage(app.browser);
  const pending = laws.filter((l) => l.pending_change).length;
  assert.ok(pending > 0);
  await page.goto(url(), { waitUntil: "networkidle" });
  assert.match((await page.locator("#facets legend").allTextContents()).join("|"), /Needs attention/);
  await page.check('input[name="flag"][value="pending"]');
  assert.ok((await summary()).startsWith(`${pending} of ${TOTAL}`), await summary());
  assert.match((await page.locator(".chip").first().textContent()), /^Flag: Change pending/);
  assert.match(page.url(), /flag=pending/);
  await page.goto(url("flag=pending&flag=bogus"), { waitUntil: "networkidle" });
  assert.equal(await page.locator('input[name="flag"]:checked').count(), 1);
  assert.deepEqual(problems, []);
  await page.context().close();
});
