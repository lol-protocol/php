import { after, test } from "node:test";
import assert from "node:assert/strict";
import { defineStatus } from "../../../leyes-comunes/tests/e2e-status.js";
import { newPage, settle, cardField, readNews } from "./browser.js";
import { app, skip, rows, url } from "./env.js";

after(() => app.close());

defineStatus({ app, laws: rows, url });

test("the card lists every field with its source, upcoming changes and the change history", { skip }, async () => {
  const { page, problems } = await newPage(app.browser);
  await settle(page, url("country=sa"));
  const card = page.locator("#countryCard");
  const details = card.locator("details.law-details");
  assert.equal(await details.evaluate((el) => el.open), true);
  assert.ok((await details.locator(".detail-grid > div").count()) >= 8);
  assert.match(await details.locator(".history").textContent(), /Law: Copyright Law 2026.*\(was: Saudi Copyright Law\)/);

  await settle(page, url("country=pk"));
  assert.match(await card.locator(".card-pending").textContent(), /Upcoming change · .*anti-circumvention clause/);
  assert.match(await page.locator("#lawsTableBody").textContent(), /Change pending/);
  const sourced = card.locator(".detail-grid a.field-source").first();
  assert.match(await sourced.getAttribute("aria-label"), /^Source: .+ · (high|medium|low) confidence · checked /);
  assert.deepEqual(problems, []);
  await page.context().close();
});

test("the card shows how complete a record is; the list of recent changes opens a jurisdiction", { skip }, async () => {
  const { page } = await newPage(app.browser);
  await settle(page, url("country=ug"));
  const filled = await cardField(page, "Completeness");
  assert.match(filled, /^\d+ of \d+ fields filled \(\d+%\) · \d+ with a source$/);

  await settle(page, url("region=europe"));
  const { visible, items, dates, first } = await readNews(page);
  assert.equal(visible, true);
  assert.ok(items >= 2 && items <= 16, `${items} items`);
  assert.deepEqual([...dates].sort().reverse(), dates, "newest first");
  const name = (await first.textContent()).trim();
  await first.click();
  assert.match(await page.locator("#countryCard h2").textContent(), new RegExp(name));
  await page.context().close();
});
