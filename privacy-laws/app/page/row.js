// One row of the results table (registered as hooks.rowHtml).
import { t } from "../translations/i18n.js";
import { safeUrl } from "../lib/util.js";
import { TODAY, app, dateHtml, esc, sourceLink, valueHtml } from "../lib/view.js";

export function rowHtml(row) {
  const url = safeUrl(row.website_url);
  const checked = app.selected.has(row.id) ? " checked" : "";
  const label = `${t("table.select")}: ${row.country_name} — ${row.law_name}`;
  return `
    <tr>
      <td><input type="checkbox" data-id="${esc(row.id)}" aria-label="${esc(label)}"${checked} /></td>
      <td><button type="button" class="link-button" data-country="${esc(row.tld)}" title="${esc(
        t("table.onlyCountry", { name: row.country_name })
      )}">${esc(row.country_name)}</button></td>
      <td>${esc(row.law_name)}${
        row.confidence === "low" ? ` <span class="badge badge-outline">${esc(t("table.lowConfidence"))}</span>` : ""
      }${row.pending_change ? ` <span class="badge badge-outline" title="${esc(row.pending_change)}">${esc(t("table.pending"))}</span>` : ""}</td>
      <td class="nowrap col-optional">${dateHtml(row.enactment_date)}</td>
      <td class="nowrap">${dateHtml(row.effective_date)}${
        row.effective_date > TODAY ? ` <span class="badge">${esc(t("table.upcoming"))}</span>` : ""
      }</td>
      <td>${esc(row.enforcement_authority)}</td>
      <td class="col-optional"><small>${valueHtml(row.penalties_range)}</small></td>
      <td class="col-source">${sourceLink(url, row.law_name)}</td>
    </tr>`;
}
