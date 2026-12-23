// Minimal single-series bar chart built from plain HTML/CSS (styles: styles/filters.css, .viz*).
// All text reaches the DOM through textContent, so data can never inject markup.
//
// spec = {
//   title, subtitle,
//   bars: [{ key, label, name?, value, items?: [{ primary, secondary }], showLabel?: boolean }],
//                                       label = short axis text, name = long text for tooltip/table/screen readers
//   formatValue(n): string,            // "17 laws"
//   labels: { showTable, showChart, category, value, details, more(n) },
//   showTable?: boolean, onToggle?(isTable)   // remember the table/chart choice across re-renders
// }
export { niceScale } from "./chart/scale.js";
export { renderBarChart } from "./chart/render.js";
