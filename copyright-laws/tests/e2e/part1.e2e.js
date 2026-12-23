import assert from "node:assert/strict";
import { assertShown, cardField, pageTest, search, settle, shownCount } from "./browser.js";
import { app, rows, N, J, YEARS, OTHER, BARS, PTYPES, count, url } from "./env.js";

pageTest(app, "initial view: every law, one chart bar per term, data-driven facets", async ({ page, summary }) => {
  await settle(page, url());
  assert.equal(await summary(), `${N} of ${N} laws · ${J} jurisdictions`);
  assert.equal(await page.locator("#lawsTableBody tr").count(), N);
  assert.equal(await page.locator(".viz-col").count(), BARS);
  assert.equal((await page.locator(".viz-x").allTextContents()).join(" "), [...YEARS.map((y) => `+${y}`), ...(OTHER ? ["Other"] : [])].join(" "));
  // The protection-type facet shows once a second type exists.
  assert.equal(await page.locator('input[name="ptype"]').count(), PTYPES > 1 ? PTYPES : 0);
  assert.equal(
    (await page.locator("#facets legend").allTextContents()).join("|"),
    `Region|Treaties|Protection term|Data status|Needs attention${PTYPES > 1 ? "|Protection type" : ""}`
  );
  assert.equal(await page.locator('label.check:has(input[value="WCT"])').getAttribute("title"), "WIPO Copyright Treaty (WCT)");
});

pageTest(app, "a single jurisdiction shows its card with treaty badges", async ({ page }) => {
  await settle(page, url());
  await search(page, "gb");
  const gb = rows.find((r) => r.country_code === "GB");
  const row = await page.locator("#lawsTableBody tr").first().textContent();
  assert.ok(row.includes("Copyright, Designs and Patents Act 1988") && row.includes("Author's life + 70 years"), row);
  assert.match(await page.locator("#countryCard h2").textContent(), /United Kingdom/);
  assert.equal((await page.locator("#countryCard .badge-list .badge").allTextContents()).join(","), gb.treaties.join(","));
});

pageTest(app, "the card separates confirmed memberships, confirmed non-memberships and unknowns", async ({ page }) => {
  await settle(page, url("country=tw"));
  const rowOf = (label) => cardField(page, label);
  assert.equal((await rowOf("Party to")).trim(), "TRIPS");
  assert.match(await rowOf("Not a party"), /Berne/);
  const tw = rows.find((r) => r.country_code === "TW");
  assert.equal((await rowOf("Not confirmed")).trim(), tw.treatiesUnconfirmed.join(", ") || "—");

  await settle(page, url("country=eu"));
  assert.match(await page.locator("#countryCard .card-notes").textContent(), /not a party to the Berne Convention/);
});

pageTest(app, "treaties combine with AND, terms with OR, and the chart axis stays put", async ({ page }) => {
  await settle(page, url());
  await page.check('input[name="treaty"][value="WCT"]');
  await assertShown(page, count((r) => r.treaties.includes("WCT")), N);
  await page.check('input[name="treaty"][value="TRIPS"]');
  await assertShown(page, count((r) => r.treaties.includes("WCT") && r.treaties.includes("TRIPS")), N);
  await page.uncheck('input[name="treaty"][value="WCT"]');
  await page.uncheck('input[name="treaty"][value="TRIPS"]');

  await page.check('input[name="term"][value="life-50"]');
  await assertShown(page, count((r) => r.termYears === 50), N);
  await page.check('input[name="term"][value="life-70"]');
  await assertShown(page, count((r) => r.termYears === 50 || r.termYears === 70), N);
  assert.match((await page.locator(".chip").allTextContents()).join("|"), /Term: Life \+ 50 years/);
  await page.check('input[name="region"][value="europe"]');
  await assertShown(page, count((r) => (r.termYears === 50 || r.termYears === 70) && r.region === "europe"), N);
  assert.equal(await page.locator(".viz-col").count(), BARS);
  await page.locator('.viz-col[aria-label^="Life + 70"]').hover();
  assert.match(await page.locator(".viz-tip-lead").textContent(), /Life \+ 70 years/);
});

pageTest(app, "search scope narrows where the query is looked for", async ({ page, summary }) => {
  await settle(page, url());
  await page.selectOption("#scope", "rights");
  await search(page, "orphan");
  assert.ok(shownCount(await summary()) >= 6, await summary());
  await page.selectOption("#scope", "authority");
  await assertShown(page, 0, N);
});
