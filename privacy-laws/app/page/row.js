// One row of the results table (registered as hooks.rowHtml).
import { t } from "../translations/i18n.js";
import { TODAY, dateHtml, esc, valueHtml } from "../lib/view.js";
import { rowFrame } from "./row-frame.js";

export const rowHtml = (row) =>
  rowFrame(
    row,
    row.website_url,
    `<td class="nowrap col-optional">${dateHtml(row.enactment_date)}</td>
      <td class="nowrap">${dateHtml(row.effective_date)}${
        row.effective_date > TODAY ? ` <span class="badge">${esc(t("table.upcoming"))}</span>` : ""
      }</td>
      <td>${esc(row.enforcement_authority)}</td>
      <td class="col-optional"><small>${valueHtml(row.penalties_range)}</small></td>`
  );
