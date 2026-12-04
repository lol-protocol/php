// The change history of a law and the recent-changes list.
import { formatDate, plural, t } from "../../translations/i18n.js";
import { $, app, esc } from "./state.js";
import { NOT_SPECIFIED, dateHtml, fieldLabel, shorten, valueHtml } from "./values.js";

/** One recorded change as a list item; `who` prefixes it with the law it belongs to (the recent-changes list). */

export function changeItem(change, who = "") {
  if (change.field === "row") return `<li>${dateHtml(change.date)} · ${who}${esc(t("card.historyAdded"))}</li>`;
  const isDate = /_date$/.test(change.field);
  const was = change.from && !NOT_SPECIFIED.test(change.from.trim())
    ? ` <span class="muted">(${esc(t("card.historyWas", { value: isDate ? formatDate(change.from) : shorten(change.from, 100) }))})</span>`
    : "";
  const now = isDate && change.to ? dateHtml(change.to) : valueHtml(shorten(change.to));
  return `<li>${dateHtml(change.date)} · ${who}<strong>${esc(fieldLabel(change.field))}</strong>: ${now}${was}</li>`;
}

export const HISTORY_SHOWN = 8;

export function historyHtml(row) {
  if (!row.changes.length) return "";
  const more = row.changes.length - HISTORY_SHOWN;
  return `
    <h3 class="history-title">${esc(t("card.history"))}</h3>
    <ul class="history">${row.changes.slice(0, HISTORY_SHOWN).map((change) => changeItem(change)).join("")}${
      more > 0 ? `<li class="muted">${esc(plural("card.historyMore", more))}</li>` : ""
    }</ul>`;
}

export const NEWS_SHOWN = 15;
/** The latest recorded changes across the laws currently listed, newest first. */

export function renderNews() {
  const section = $("newsSection");
  const entries = app.results
    .flatMap((row) => row.changes.map((change) => ({ row, change })))
    .sort((a, b) => (a.change.date < b.change.date ? 1 : a.change.date > b.change.date ? -1 : 0));
  section.hidden = entries.length === 0;
  if (!entries.length) return;
  const who = ({ row }) =>
    `<button type="button" class="link-button" data-news-country="${esc(row.tld)}" title="${esc(t("table.onlyCountry", { name: row.country_name }))}">${esc(row.country_name)}</button> — ${esc(row.law_name)}: `;
  const more = entries.length - NEWS_SHOWN;
  $("newsList").innerHTML =
    entries.slice(0, NEWS_SHOWN).map((entry) => changeItem(entry.change, who(entry))).join("") +
    (more > 0 ? `<li class="muted">${esc(plural("news.more", more))}</li>` : "");
}
