import { after, test } from "node:test";
import assert from "node:assert/strict";
import { join } from "node:path";
import { newPage } from "./browser.js";
import { app, skip, rows, N, count, url } from "./env.js";

after(() => app.close());

test("data status: a facet, a low-confidence badge and the details on the card", { skip }, async () => {
  const { page, summary } = await newPage(app.browser);
  await page.goto(url(), { waitUntil: "networkidle" });
  await page.check('input[name="source"][value="researched"]');
  await page.waitForTimeout(250);
  const researched = rows.filter((r) => r.data_status === "researched");
  assert.ok((await summary()).startsWith(`${researched.length} of ${N}`), await summary());
  assert.match(await page.locator(".chip").first().textContent(), /^Status: Web research/);

  const low = rows.find((r) => r.confidence === "low");
  await page.goto(url(`country=${low.tld}`), { waitUntil: "networkidle" });
  assert.match(await page.locator("#lawsTableBody").textContent(), /Low confidence/);
  const card = await page.locator("#countryCard .card-grid > div", { hasText: "Data status" }).locator("dd").textContent();
  assert.match(card, /Web research \(secondary sources\) · low confidence · checked/);
  await page.context().close();
});

test("the card lists every field with its source, upcoming changes and the change history", { skip }, async () => {
  const { page, problems } = await newPage(app.browser);
  await page.goto(url("country=sa"), { waitUntil: "networkidle" });
  const card = page.locator("#countryCard");
  const details = card.locator("details.law-details");
  assert.equal(await details.evaluate((el) => el.open), true);
  assert.ok((await details.locator(".detail-grid > div").count()) >= 8);
  assert.match(await details.locator(".history").textContent(), /Law: Copyright Law 2026.*\(was: Saudi Copyright Law\)/);

  await page.goto(url("country=pk"), { waitUntil: "networkidle" });
  assert.match(await card.locator(".card-pending").textContent(), /Upcoming change · .*anti-circumvention clause/);
  assert.match(await page.locator("#lawsTableBody").textContent(), /Change pending/);
  const sourced = card.locator(".detail-grid a.field-source").first();
  assert.match(await sourced.getAttribute("aria-label"), /^Source: .+ · (high|medium|low) confidence · checked /);
  assert.deepEqual(problems, []);
  await page.context().close();
});

test("rows that need attention have their own filter, and the URL keeps it", { skip }, async () => {
  const { page, summary, problems } = await newPage(app.browser);
  const pending = count((r) => r.pending_change);
  assert.ok(pending > 0);
  await page.goto(url(), { waitUntil: "networkidle" });
  assert.match((await page.locator("#facets legend").allTextContents()).join("|"), /Needs attention/);
  await page.check('input[name="flag"][value="pending"]');
  assert.ok((await summary()).startsWith(`${pending} of ${N}`), await summary());
  assert.match(await page.locator(".chip").first().textContent(), /^Flag: Change pending/);
  assert.match(page.url(), /flag=pending/);
  await page.goto(url("flag=pending&flag=bogus"), { waitUntil: "networkidle" });
  assert.equal(await page.locator('input[name="flag"]:checked').count(), 1);
  assert.deepEqual(problems, []);
  await page.context().close();
});

test("the card shows how complete a record is; the list of recent changes opens a jurisdiction", { skip }, async () => {
  const { page } = await newPage(app.browser);
  await page.goto(url("country=ug"), { waitUntil: "networkidle" });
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
  await page.context().close();
});
