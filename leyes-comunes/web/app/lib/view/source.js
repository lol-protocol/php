// Where a value comes from, and the export columns that say so.
import { formatDate, t } from "../../translations/i18n.js";
import { isReviewDue } from "../domain.js";
import { safeUrl } from "../util.js";
import { TODAY, esc } from "./state.js";
import { hostOf, sourceLabel } from "./values.js";

/** "Web research (secondary sources) · medium confidence · checked 8 Oct 2026" */
export function sourceDetail(row) {
  const parts = [sourceLabel(row.data_status)];
  if (row.confidence) parts.push(t(`confidence.${row.confidence}`));
  if (row.last_checked) parts.push(t("card.checked", { date: formatDate(row.last_checked) }));
  if (isReviewDue(row.last_checked, TODAY)) parts.push(t("card.reviewDue"));
  return parts.join(" · ");
}

export function completenessText(row) {
  return t("card.completenessValue", {
    filled: row.fieldsFilled,
    total: row.fieldsTotal,
    percent: Math.round((100 * row.fieldsFilled) / row.fieldsTotal),
    sourced: row.fieldsSourced,
  });
}

/** A small link after a value: where that one value comes from. */
export function fieldSourceHtml(source) {
  const url = source && safeUrl(source.url);
  if (!url) return "";
  const detail = [
    t("card.fieldSource", { host: hostOf(url) }),
    source.confidence ? t(`confidence.${source.confidence}`) : "",
    source.checked ? t("card.checked", { date: formatDate(source.checked) }) : "",
  ]
    .filter(Boolean)
    .join(" · ");
  return ` <a class="field-source" href="${esc(url)}" target="_blank" rel="noopener noreferrer" title="${esc(detail)}" aria-label="${esc(
    detail
  )}">${esc(hostOf(url))}<span aria-hidden="true"> ↗</span></a>`;
}

export function pendingHtml(row) {
  if (!row.pending_change) return "";
  const date = row.pending_date ? formatDate(row.pending_date) : "";
  const when = !date ? "" : row.pending_date <= TODAY ? t("card.pendingOverdue", { date }) : t("card.pendingFrom", { date });
  return `<p class="card-pending${row.pending_date && row.pending_date <= TODAY ? " is-overdue" : ""}"><strong>${esc(t("card.pending"))}</strong> · ${esc(
    row.law_name
  )}: ${esc(row.pending_change)}${when ? ` <span class="nowrap">(${esc(when)})</span>` : ""}</p>`;
}

/** One cell per law: where each value comes from, and what changed when. */
export function exportExtras(row) {
  const sources = Object.entries(row.sources)
    .map(([field, source]) => `${field}: ${source.url}${source.checked ? ` (${source.checked})` : ""}`)
    .join(" | ");
  const history = row.changes
    .map((change) => (change.field === "row" ? `${change.date} ${change.to}` : `${change.date} ${change.field}: ${change.from || "(empty)"} -> ${change.to || "(empty)"}`))
    .join(" | ");
  return { field_sources: sources, change_history: history };
}
