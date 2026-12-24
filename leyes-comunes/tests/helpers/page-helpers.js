// Page-level helpers shared by the browser tests: they read the app the way a visitor sees it.
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";

/** Opens `target` and waits until the app has finished loading its data. */
export const settle = (page, target) => page.goto(target, { waitUntil: "networkidle" });

/** Types in the search box and waits for the results: the address, which the page writes last, carries the query. */
export async function search(page, text) {
  await page.fill("#q", text);
  await page.waitForFunction((q) => (new URLSearchParams(location.search).get("q") ?? "") === q, text.trim());
}

/** Opens the advanced filters, unless they already are. */
export async function openFilters(page) {
  if (await page.locator("#advanced").evaluate((e) => !e.open)) await page.click("#advanced > summary");
}

/** The summary says "<shown> of <total> laws…". */
export async function assertShown(page, shown, total) {
  const summary = await page.locator("#resultsSummary").textContent();
  assert.ok(summary.startsWith(`${shown} of ${total} `), `expected ${shown} of ${total}: ${summary}`);
}

/** The text of one row ("Data status", "Completeness"…) of the country card, trimmed. */
export const cardField = async (page, label) =>
  (await page.locator("#countryCard .card-grid > div", { hasText: label }).first().locator("dd").textContent()).trim();

/** Opens the news section and reads it: whether it shows, how many items, their dates and the first country link. */
export async function readNews(page) {
  const news = page.locator("#newsSection");
  const visible = await news.isVisible();
  await news.locator("summary").click();
  const items = await news.locator("#newsList li").count();
  const dates = await news.locator("#newsList li > time:first-of-type").evaluateAll((els) => els.map((el) => el.getAttribute("datetime")));
  return { visible, items, dates, first: news.locator("#newsList [data-news-country]").first() };
}

/** The columns of the laws table that are not hidden at this width: their headers and how many cells the first row shows. */
export async function visibleColumns(page) {
  const headers = await page.locator("#lawsTable thead th").evaluateAll((ths) =>
    ths.filter((th) => getComputedStyle(th).display !== "none").map((th) => th.textContent.trim())
  );
  const cells = await page.locator("#lawsTableBody tr").first().locator("td").evaluateAll((tds) => tds.filter((td) => getComputedStyle(td).display !== "none").length);
  return { headers, cells };
}

/** The open comparison: its columns, the criteria rows it shows and how many of them differ. */
export async function readComparison(page) {
  const count = (selector) => page.locator(`#comparisonResults ${selector}`).count();
  return { columns: await count("thead th"), rows: await count("tbody tr"), differing: await count("tbody tr.is-diff") };
}

/** Shown/total from "12 of 102 laws · …" (English UI). */
export const shownCount = (summary) => Number(summary.match(/^(\d+)/)[1]);

/** Clicks the export button and returns the downloaded file: `raw` as saved and `text` without the UTF-8 BOM. */
export async function downloadExport(page) {
  const [download] = await Promise.all([page.waitForEvent("download"), page.click("#exportBtn")]);
  const raw = readFileSync(await download.path(), "utf-8");
  return { raw, text: raw.replace(/^\uFEFF/, "") };
}

/** Which element has focus, in a readable form. */
export const focused = (page) =>
  page.evaluate(() => {
    const a = document.activeElement;
    if (!a) return "none";
    return `${a.tagName}${a.id ? `#${a.id}` : ""}${a.dataset.chip != null ? `[chip ${a.dataset.chip}]` : ""}`;
  });
