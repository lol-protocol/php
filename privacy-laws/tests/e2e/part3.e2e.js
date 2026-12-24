import assert from "node:assert/strict";
import { assertShown, cardField, openFilters, pageTest, settle } from "./browser.js";
import { app, laws, TOTAL, having, url } from "./env.js";

pageTest(app, "the card separates frameworks taken part in, ruled out and not confirmed", async ({ page }) => {
  await settle(page, url("country=us"));
  const rowOf = (label) => cardField(page, label);
  const us = laws.find((l) => l.tld === "us");
  assert.equal(await rowOf("Takes part in"), us.frameworks.split("/").join(""));
  assert.equal(await rowOf("Does not take part in"), us.frameworks_not.split("/").join(""));
  const unconfirmed = ["GDPR", "EU-Adequacy", "CoE-108", "APEC-CBPR"].filter((f) => !`${us.frameworks}/${us.frameworks_not}`.split("/").includes(f));
  assert.equal(await rowOf("Not confirmed"), unconfirmed.join(", ") || "—");
});

pageTest(app, "frameworks facet: AND semantics, URL state, localised labels", async ({ page }) => {
  await settle(page, url());
  await openFilters(page);
  assert.equal(await page.locator('input[name="framework"]').count(), 4);

  await page.check('input[name="framework"][value="GDPR"]');
  await page.waitForTimeout(250);
  await assertShown(page, having("GDPR"), TOTAL);
  assert.ok(page.url().includes("framework=GDPR"));
  assert.match(await page.locator(".chip").first().textContent(), /^Framework: GDPR/);

  await page.check('input[name="framework"][value="CoE-108"]');
  await page.waitForTimeout(250);
  await assertShown(page, having("GDPR", "CoE-108"), TOTAL);
  await page.check('input[name="framework"][value="APEC-CBPR"]');
  await page.waitForTimeout(250);
  assert.ok(await page.locator("#emptyState").isVisible());
  await page.reload({ waitUntil: "networkidle" });
  assert.equal(await page.locator('input[name="framework"]:checked').count(), 3);

  await settle(page, `${app.base}?framework=GDPR&lang=deu`);
  assert.match(await page.locator(".chip").first().textContent(), /^Rahmenwerk: GDPR/);
  const label = await page.locator('input[name="framework"][value="GDPR"]').evaluate((el) => el.closest("label").title);
  assert.match(label, /Datenschutz-Grundverordnung/);
});

pageTest(app, "laws not yet in force are flagged; out-of-range years do not block Search", async ({ page, summary }) => {
  const future = laws.find((l) => l.effective_date > new Date().toISOString().slice(0, 10));
  if (future) {
    await settle(page, url(`country=${future.tld}`));
    assert.match(await page.locator("#lawsTableBody").textContent(), /Not yet in force/);
  }
  await settle(page, url());
  const before = await summary();
  await page.fill('[name="year-to"]', "2999");
  await page.locator('[name="year-to"]').dispatchEvent("change");
  await page.fill("#q", "gdpr");
  await page.keyboard.press("Enter");
  await page.waitForTimeout(300);
  assert.notEqual(await summary(), before);
});
