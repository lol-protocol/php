// One tooltip for the whole chart, shown on hover and on keyboard focus.
import { el } from "./dom.js";

const MAX_TOOLTIP_ITEMS = 6;

function fill(tip, spec, bar) {
  tip.replaceChildren();
  const lead = el("div", "viz-tip-lead");
  lead.append(el("strong", null, spec.formatValue(bar.value)), el("span", "viz-tip-label", bar.name ?? bar.label));
  tip.append(lead);
  const items = bar.items ?? [];
  if (!items.length) return;
  const list = el("ul", "viz-tip-list");
  for (const item of items.slice(0, MAX_TOOLTIP_ITEMS)) {
    const li = el("li");
    li.append(el("span", null, item.primary));
    if (item.secondary) li.append(el("span", "viz-tip-label", item.secondary));
    list.append(li);
  }
  tip.append(list);
  if (items.length > MAX_TOOLTIP_ITEMS) {
    tip.append(el("div", "viz-tip-label", spec.labels.more(items.length - MAX_TOOLTIP_ITEMS)));
  }
}

export function createTooltip(spec, figure, columns) {
  const tip = el("div", "viz-tip");
  tip.setAttribute("role", "tooltip");
  tip.hidden = true;

  function showTip(index) {
    fill(tip, spec, spec.bars[index]);
    tip.hidden = false;
    const fig = figure.getBoundingClientRect();
    const col = columns[index].getBoundingClientRect();
    const width = tip.offsetWidth;
    let left = col.left - fig.left + col.width / 2 - width / 2;
    left = Math.max(4, Math.min(left, fig.width - width - 4));
    const top = Math.max(4, Math.min(col.top - fig.top + 4, fig.height - tip.offsetHeight - 4));
    tip.style.left = `${left}px`;
    tip.style.top = `${top}px`;
  }
  const hideTip = () => {
    tip.hidden = true;
  };

  columns.forEach((col, index) => {
    col.addEventListener("pointerenter", () => {
      if (spec.bars[index].value > 0) showTip(index);
    });
    col.addEventListener("pointerleave", hideTip);
    col.addEventListener("focus", () => showTip(index));
    col.addEventListener("blur", hideTip);
  });
  return { tip, hideTip };
}
