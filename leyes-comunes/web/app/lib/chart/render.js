// Puts the pieces together: head with the chart/table toggle, axis + bars, tooltip, table twin.
import { buildAxis } from "./axis.js";
import { buildColumns } from "./columns.js";
import { el } from "./dom.js";
import { bindArrowKeys } from "./keyboard.js";
import { niceScale } from "./scale.js";
import { buildTable } from "./table.js";
import { createTooltip } from "./tooltip.js";

function buildHead(spec) {
  const head = el("div", "viz-head");
  const titles = el("div");
  titles.append(el("h3", "viz-title", spec.title), el("p", "viz-sub", spec.subtitle));
  const toggle = el("button", "btn btn-sm btn-outline viz-toggle", spec.labels.showTable);
  toggle.type = "button";
  toggle.setAttribute("aria-pressed", "false");
  head.append(titles, toggle);
  return { head, toggle };
}

export function renderBarChart(host, spec) {
  host.replaceChildren();
  if (!spec.bars.length) return null;

  const max = Math.max(...spec.bars.map((b) => b.value));
  const scale = niceScale(max);
  const peakIndex = spec.bars.findIndex((b) => b.value === max);

  const figure = el("figure", "viz");
  figure.style.setProperty("--cols", String(spec.bars.length));
  const { head, toggle } = buildHead(spec);

  const body = el("div", "viz-body");
  const { yaxis, grid } = buildAxis(scale);
  const { cols, columns } = buildColumns(spec, scale, peakIndex);
  const scroll = el("div", "viz-scroll");
  const plot = el("div", "viz-plot");
  plot.append(grid, cols);
  scroll.append(plot);
  body.append(yaxis, scroll);

  const { tip, hideTip } = createTooltip(spec, figure, columns);
  bindArrowKeys(cols, columns, hideTip);
  const tableWrap = buildTable(spec);

  const setTableView = (showingTable) => {
    toggle.setAttribute("aria-pressed", String(showingTable));
    toggle.textContent = showingTable ? spec.labels.showChart : spec.labels.showTable;
    body.hidden = showingTable;
    tableWrap.hidden = !showingTable;
    hideTip();
  };
  toggle.addEventListener("click", () => {
    const showingTable = toggle.getAttribute("aria-pressed") !== "true";
    setTableView(showingTable);
    spec.onToggle?.(showingTable);
  });
  if (spec.showTable) setTableView(true);

  figure.append(head, body, tip, tableWrap);
  host.append(figure);
  return figure;
}
