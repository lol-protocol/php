import { after, test } from "node:test";
import assert from "node:assert/strict";
import { join } from "node:path";
import { newPage, shownCount } from "./browser.js";
import { app, skip, rows, N, J, YEARS, OTHER, BARS, PTYPES, count, url } from "./env.js";

after(() => app.close());

test("initial view: every law, one chart bar per term, data-driven facets", { skip }, async () => {
  const { page, summary, problems } = await newPage(app.browser);
  await page.goto(url(), { waitUntil: "networkidle" });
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
  assert.deepEqual(problems, []);
  await page.context().close();
});

test("a single jurisdiction shows its card with treaty badges", { skip }, async () => {
  const { page } = await newPage(app.browser);
  await page.goto(url(), { waitUntil: "networkidle" });
  await page.fill("#q", "gb");
  await page.waitForTimeout(250);
  const gb = rows.find((r) => r.country_code === "GB");
  const row = await page.locator("#lawsTableBody tr").first().textContent();
  assert.ok(row.includes("Copyright, Designs and Patents Act 1988") && row.includes("Author's life + 70 years"), row);
  assert.match(await page.locator("#countryCard h2").textContent(), /United Kingdom/);
  assert.equal((await page.locator("#countryCard .badge-list .badge").allTextContents()).join(","), gb.treaties.join(","));
  await page.context().close();
});

test("the card separates confirmed memberships, confirmed non-memberships and unknowns", { skip }, async () => {
  const { page } = await newPage(app.browser);
  await page.goto(url("country=tw"), { waitUntil: "networkidle" });
  const rowOf = async (label) => page.locator("#countryCard .card-grid > div", { hasText: label }).locator("dd").textContent();
  assert.equal((await rowOf("Party to")).trim(), "TRIPS");
  assert.match(await rowOf("Not a party"), /Berne/);
  const tw = rows.find((r) => r.country_code === "TW");
  assert.equal((await rowOf("Not confirmed")).trim(), tw.treatiesUnconfirmed.join(", ") || "—");

  await page.goto(url("country=eu"), { waitUntil: "networkidle" });
  assert.match(await page.locator("#countryCard .card-notes").textContent(), /not a party to the Berne Convention/);
  await page.context().close();
});

test("treaties combine with AND, terms with OR, and the chart axis stays put", { skip }, async () => {
  const { page, summary } = await newPage(app.browser);
  await page.goto(url(), { waitUntil: "networkidle" });
  await page.check('input[name="treaty"][value="WCT"]');
  assert.ok((await summary()).startsWith(`${count((r) => r.treaties.includes("WCT"))} of ${N}`), await summary());
  await page.check('input[name="treaty"][value="TRIPS"]');
  assert.ok((await summary()).startsWith(`${count((r) => r.treaties.includes("WCT") && r.treaties.includes("TRIPS"))} of ${N}`), await summary());
  await page.uncheck('input[name="treaty"][value="WCT"]');
  await page.uncheck('input[name="treaty"][value="TRIPS"]');

  await page.check('input[name="term"][value="life-50"]');
  assert.ok((await summary()).startsWith(`${count((r) => r.termYears === 50)} of ${N}`), await summary());
  await page.check('input[name="term"][value="life-70"]');
  assert.ok((await summary()).startsWith(`${count((r) => r.termYears === 50 || r.termYears === 70)} of ${N}`), await summary());
  assert.match((await page.locator(".chip").allTextContents()).join("|"), /Term: Life \+ 50 years/);
  await page.check('input[name="region"][value="europe"]');
  assert.ok(
    (await summary()).startsWith(`${count((r) => (r.termYears === 50 || r.termYears === 70) && r.region === "europe")} of ${N}`),
    await summary()
  );
  assert.equal(await page.locator(".viz-col").count(), BARS);
  await page.locator('.viz-col[aria-label^="Life + 70"]').hover();
  assert.match(await page.locator(".viz-tip-lead").textContent(), /Life \+ 70 years/);
  await page.context().close();
});

test("search scope narrows where the query is looked for", { skip }, async () => {
  const { page, summary } = await newPage(app.browser);
  await page.goto(url(), { waitUntil: "networkidle" });
  await page.selectOption("#scope", "rights");
  await page.fill("#q", "orphan");
  await page.waitForTimeout(250);
  assert.ok(shownCount(await summary()) >= 6, await summary());
  await page.selectOption("#scope", "authority");
  assert.ok((await summary()).startsWith(`0 of ${N}`), await summary());
  await page.context().close();
});
