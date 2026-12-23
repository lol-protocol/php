// The y axis labels and the horizontal grid lines behind the bars.
import { el } from "./dom.js";

export function buildAxis(scale) {
  const yaxis = el("div", "viz-yaxis");
  yaxis.setAttribute("aria-hidden", "true");
  const grid = el("div", "viz-grid");
  grid.setAttribute("aria-hidden", "true");
  for (let tick = 0; tick <= scale.max; tick += scale.step) {
    const position = String(tick / scale.max);
    const label = el("span", "viz-ytick", String(tick));
    label.style.setProperty("--p", position);
    yaxis.append(label);
    const line = el("i", tick === 0 ? "viz-baseline" : "");
    line.style.setProperty("--p", position);
    grid.append(line);
  }
  return { yaxis, grid };
}
