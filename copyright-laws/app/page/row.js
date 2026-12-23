// One row of the results table (registered as hooks.rowHtml).
import { esc, valueHtml } from "../lib/view.js";
import { rowFrame } from "./row-frame.js";

export const rowHtml = (row) =>
  rowFrame(
    row,
    row.linked_resources,
    `<td><small>${esc(row.term_of_protection)}</small></td>
      <td class="col-optional"><small>${valueHtml(row.author_rights)}</small></td>
      <td class="col-optional"><small>${valueHtml(row.moral_rights)}</small></td>
      <td><small>${valueHtml(row.treaties.join(", "))}</small></td>`
  );
