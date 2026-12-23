// The bars: one focusable column per value.
import { el } from "./dom.js";

export function buildColumns(spec, scale, peakIndex) {
  const cols = el("div", "viz-cols");
  cols.setAttribute("role", "group");
  cols.setAttribute("aria-label", spec.title);
  const columns = spec.bars.map((bar, index) => {
    const col = el("div", "viz-col");
    col.tabIndex = index === 0 ? 0 : -1;
    col.setAttribute("role", "img");
    col.setAttribute("aria-label", `${bar.name ?? bar.label}: ${spec.formatValue(bar.value)}`);

    const wrap = el("span", "viz-barwrap");
    const mark = el("span", "viz-bar");
    mark.style.setProperty("--v", String(bar.value / scale.max));
    wrap.append(mark);
    if (index === peakIndex && bar.value > 0) {
      const peak = el("span", "viz-peak", String(bar.value));
      peak.style.setProperty("--v", String(bar.value / scale.max));
      wrap.append(peak);
    }
    col.append(wrap, el("span", "viz-x", bar.showLabel === false ? "" : bar.label));
    cols.append(col);
    return col;
  });
  return { cols, columns };
}
