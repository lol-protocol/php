// What a visitor does with the records in both modules: compare, read a card, follow chips, export, use a small screen.
import { test } from "node:test";
import assert from "node:assert/strict";
import { newPage } from "./helpers/browser.js";
import { cardField, downloadExport, focused, readComparison, readNews, settle, visibleColumns } from "./helpers/page-helpers.js";

/** The open comparison of two laws: which criteria it shows, "only the differences", and where focus goes on closing it. */
export async function checkComparison(page, criteria) {
  const { columns, rows, differing } = await readComparison(page);
  assert.equal(columns, 3);
  // Criteria where every selected law is empty are left out; the rest are marked as differing or not.
  assert.ok(rows >= 3 && rows <= criteria.length, `${rows} rows`);
  assert.ok(differing > 0);
  await page.check("#onlyDiff");
  assert.equal(await page.locator("#comparisonResults tbody tr:visible").count(), differing, "only the rows that differ stay visible");
  await page.uncheck("#onlyDiff");
  await page.locator("#closeComparison").focus();
  await page.keyboard.press("Enter");
  assert.equal(await focused(page), "BUTTON#compareBtn", "closing the comparison returns focus to its button");
}

/**
 * ctx: what is each module's own: app (openApp()) and url(query), from its tests/e2e/env.js; twoChips, a query that shows
 * two chips; columns, one that a small screen hides and one that it keeps; complete, the tld of a country with sources;
 * compare, two countries with sources; exportRegion, the region they are in; exportedSource, a source as the export writes it.
 */
export function defineRecords({ app, url, twoChips, columns, complete, compare, exportRegion, exportedSource }) {
  const { skip } = app;

  test("chips: focus moves to the next chip, then to the search box", { skip }, async () => {
    const { page } = await newPage(app.browser);
    const badge = () => page.locator("#filterCount").evaluate((el) => getComputedStyle(el).display);
    await settle(page, url(twoChips));
    assert.notEqual(await badge(), "none");
    await page.locator('#chips [data-chip="0"]').focus();
    await page.keyboard.press("Enter");
    assert.equal(await focused(page), "BUTTON[chip 0]");
    await page.keyboard.press("Enter");
    assert.equal(await focused(page), "INPUT#q");
    assert.equal(await badge(), "none", "the empty badge is hidden");

    await settle(page, url(twoChips));
    await page.locator("#chips [data-clear-filters]").focus();
    await page.keyboard.press("Enter");
    assert.equal(await focused(page), "INPUT#q");
    await page.context().close();
  });

  test("on small screens secondary columns give way and header/body stay aligned", { skip }, async () => {
    const { page } = await newPage(app.browser, { viewport: { width: 600, height: 900 } });
    await settle(page, url());
    const { headers, cells } = await visibleColumns(page);
    assert.ok(!headers.includes(columns.hidden) && headers.includes(columns.kept), headers.join(" | "));
    assert.equal(cells, headers.length);
    await page.context().close();
  });

  test("the card shows how complete a record is; the list of recent changes opens a country", { skip }, async () => {
    const { page, summary } = await newPage(app.browser);
    await settle(page, url(`country=${complete}`));
    assert.match(await cardField(page, "Completeness"), /^\d+ of \d+ fields filled \(\d+%\) · \d+ with a source$/);

    await settle(page, url("region=europe"));
    const { visible, items, dates, first } = await readNews(page);
    assert.equal(visible, true);
    assert.ok(items >= 2 && items <= 16, `${items} items`);
    assert.deepEqual([...dates].sort().reverse(), dates, "newest first");
    const name = (await first.textContent()).trim();
    await first.click();
    assert.match(await page.locator("#countryCard h2").textContent(), new RegExp(name));
    assert.match(await summary(), /^[1-9]\d* of/);
    await page.context().close();
  });

  test("the comparison links each value to its source, and the export can include sources and history", { skip }, async () => {
    const { page } = await newPage(app.browser);
    await settle(page, url());
    for (const country of compare) await page.locator(`#lawsTableBody input[aria-label^="Select: ${country}"]`).check();
    await page.click("#compareBtn");
    assert.ok((await page.locator("#comparisonResults a.field-source").count()) >= 1, "at least one value shows its source");
    await page.click("#closeComparison");

    await page.check(`input[name="region"][value="${exportRegion}"]`);
    await page.check("#exportExtra");
    const { text } = await downloadExport(page);
    assert.match(text.split("\n")[0], /,field_sources,change_history$/);
    assert.match(text, exportedSource);
    await page.context().close();
  });
}
