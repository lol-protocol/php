// A row of the results table: the cells both modules have around the ones each gives (its row.js).
import { t } from "../translations/i18n.js";
import { safeUrl } from "../lib/util.js";
import { app, esc, sourceLink } from "../lib/view.js";

/** `url` is the law's reference page and `cells` the HTML of the module's own cells. */
export function rowFrame(row, url, cells) {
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
      ${cells}
      <td class="col-source">${sourceLink(safeUrl(url), row.law_name)}</td>
    </tr>`;
}
