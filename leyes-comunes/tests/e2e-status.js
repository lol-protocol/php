// The filters both modules offer on the state of a record: where its data comes from, and what needs attention.
import assert from "node:assert/strict";
import { pageTest } from "./helpers/browser.js";
import { assertShown, cardField, openFilters, settle } from "./helpers/page-helpers.js";

/** ctx: what is each module's own: app (openApp()), laws (its rows, with their tld) and url(query), from its tests/e2e/env.js. */
export function defineStatus({ app, laws, url }) {
  pageTest(app, "data status: a facet, a low-confidence badge and the details on the card", async ({ page }) => {
    await settle(page, url());
    await openFilters(page);
    await page.check('input[name="source"][value="researched"]');
    await page.waitForTimeout(250);
    const researched = laws.filter((l) => l.data_status === "researched");
    await assertShown(page, researched.length, laws.length);
    assert.match(await page.locator(".chip").first().textContent(), /^Status: Web research/);

    const low = laws.find((l) => l.confidence === "low");
    await settle(page, url(`country=${low.tld}`));
    assert.match(await page.locator("#lawsTableBody").textContent(), /Low confidence/);
    const card = await cardField(page, "Data status");
    assert.match(card, /Web research \(secondary sources\) · low confidence · checked/);
  });

  pageTest(app, "rows that need attention have their own filter, and the URL keeps it", async ({ page }) => {
    const pending = laws.filter((l) => l.pending_change).length;
    assert.ok(pending > 0);
    await settle(page, url());
    assert.match((await page.locator("#facets legend").allTextContents()).join("|"), /Needs attention/);
    await page.check('input[name="flag"][value="pending"]');
    await assertShown(page, pending, laws.length);
    assert.match((await page.locator(".chip").first().textContent()), /^Flag: Change pending/);
    assert.match(page.url(), /flag=pending/);
    await settle(page, url("flag=pending&flag=bogus"));
    assert.equal(await page.locator('input[name="flag"]:checked').count(), 1);
  });
}
