// The chart of laws per year.
import { plural, t } from "../translations/i18n.js";
import { buildChartBars } from "../lib/domain.js";
import { app } from "../lib/view.js";
import { drawChart } from "./chart-host.js";

export function renderChart() {
  const bars = buildChartBars(app.results);
  const first = bars[0]?.label;
  const last = bars.at(-1)?.label;
  drawChart(bars, {
    subtitle: t("chart.subtitle", {
      laws: plural("unit.law", app.results.length),
      span: first === last ? first : `${first}–${last}`,
    }),
    category: t("chart.colYear"),
  });
}
