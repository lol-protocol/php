import { after, test } from "node:test";
import assert from "node:assert/strict";
import { join } from "node:path";
import { newPage } from "./browser.js";
import { app, skip, laws, TOTAL, having, url } from "./env.js";

after(() => app.close());

test("the card separates frameworks taken part in, ruled out and not confirmed", { skip }, async () => {
  const { page } = await newPage(app.browser);
  await page.goto(url("country=us"), { waitUntil: "networkidle" });
  const rowOf = async (label) => (await page.locator("#countryCard .card-grid > div", { hasText: label }).first().locator("dd").textContent()).trim();
  const us = laws.find((l) => l.tld === "us");
  assert.equal(await rowOf("Takes part in"), us.frameworks.split("/").join(""));
  assert.equal(await rowOf("Does not take part in"), us.frameworks_not.split("/").join(""));
  const unconfirmed = ["GDPR", "EU-Adequacy", "CoE-108", "APEC-CBPR"].filter((f) => !`${us.frameworks}/${us.frameworks_not}`.split("/").includes(f));
  assert.equal(await rowOf("Not confirmed"), unconfirmed.join(", ") || "—");
  await page.context().close();
});

test("frameworks facet: AND semantics, URL state, localised labels", { skip }, async () => {
  const { page, summary } = await newPage(app.browser);
  await page.goto(url(), { waitUntil: "networkidle" });
  if (!(await page.evaluate(() => document.querySelector("#advanced").open))) await page.click("#advanced summary");
  assert.equal(await page.locator('input[name="framework"]').count(), 4);

  await page.check('input[name="framework"][value="GDPR"]');
  await page.waitForTimeout(250);
  assert.ok((await summary()).startsWith(`${having("GDPR")} of ${TOTAL}`), await summary());
  assert.ok(page.url().includes("framework=GDPR"));
  assert.match(await page.locator(".chip").first().textContent(), /^Framework: GDPR/);

  await page.check('input[name="framework"][value="CoE-108"]');
  await page.waitForTimeout(250);
  assert.ok((await summary()).startsWith(`${having("GDPR", "CoE-108")} of ${TOTAL}`), await summary());
  await page.check('input[name="framework"][value="APEC-CBPR"]');
  await page.waitForTimeout(250);
  assert.ok(await page.locator("#emptyState").isVisible());
  await page.reload({ waitUntil: "networkidle" });
  assert.equal(await page.locator('input[name="framework"]:checked').count(), 3);

  await page.goto(`${app.base}?framework=GDPR&lang=deu`, { waitUntil: "networkidle" });
  assert.match(await page.locator(".chip").first().textContent(), /^Rahmenwerk: GDPR/);
  const label = await page.locator('input[name="framework"][value="GDPR"]').evaluate((el) => el.closest("label").title);
  assert.match(label, /Datenschutz-Grundverordnung/);
  await page.context().close();
});

test("laws not yet in force are flagged; out-of-range years do not block Search", { skip }, async () => {
  const { page, summary } = await newPage(app.browser);
  const future = laws.find((l) => l.effective_date > new Date().toISOString().slice(0, 10));
  if (future) {
    await page.goto(url(`country=${future.tld}`), { waitUntil: "networkidle" });
    assert.match(await page.locator("#lawsTableBody").textContent(), /Not yet in force/);
  }
  await page.goto(url(), { waitUntil: "networkidle" });
  const before = await summary();
  await page.fill('[name="year-to"]', "2999");
  await page.locator('[name="year-to"]').dispatchEvent("change");
  await page.fill("#q", "gdpr");
  await page.keyboard.press("Enter");
  await page.waitForTimeout(300);
  assert.notEqual(await summary(), before);
  await page.context().close();
});

test("on small screens secondary columns give way and header/body stay aligned", { skip }, async () => {
  const { page } = await newPage(app.browser, { viewport: { width: 600, height: 900 } });
  await page.goto(url(), { waitUntil: "networkidle" });
  const headers = await page.locator("#lawsTable thead th").evaluateAll((ths) =>
    ths.filter((th) => getComputedStyle(th).display !== "none").map((th) => th.textContent.trim())
  );
  assert.ok(!headers.includes("Enacted") && headers.includes("In force"), headers.join(" | "));
  const cells = await page.locator("#lawsTableBody tr").first().locator("td").evaluateAll((tds) => tds.filter((td) => getComputedStyle(td).display !== "none").length);
  assert.equal(cells, headers.length);
  await page.context().close();
});
