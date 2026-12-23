// Table twin of the chart: every value reachable without hovering.
import { el } from "./dom.js";

export function buildTable(spec) {
  const tableWrap = el("div", "viz-tablewrap table-container");
  tableWrap.hidden = true;
  const table = el("table", "data-table viz-table");
  table.append(el("caption", "sr-only", spec.title));
  const headRow = el("tr");
  for (const text of [spec.labels.category, spec.labels.value, spec.labels.details]) {
    const th = el("th", null, text);
    th.scope = "col";
    headRow.append(th);
  }
  const thead = el("thead");
  thead.append(headRow);
  table.append(thead);
  const tbody = el("tbody");
  for (const bar of spec.bars) {
    if (!bar.value) continue;
    const tr = el("tr");
    const details = (bar.items ?? []).map((i) => (i.secondary ? `${i.primary} — ${i.secondary}` : i.primary)).join("; ");
    tr.append(el("td", null, bar.name ?? bar.label), el("td", null, String(bar.value)), el("td", null, details));
    tbody.append(tr);
  }
  table.append(tbody);
  tableWrap.append(table);
  return tableWrap;
}
