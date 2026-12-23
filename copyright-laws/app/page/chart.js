// The chart of laws by term of protection.
import { plural, t } from "../translations/i18n.js";
import { buildChartBars } from "../lib/domain.js";
import { app } from "../lib/view.js";
import { drawChart } from "./chart-host.js";
import { termLabel } from "./names.js";

export function renderChart() {
  // The bars come from the whole dataset, so with no results they would all be zero: better no chart.
  const bars = app.results.length ? buildChartBars(app.results, app.data.rows) : [];
  drawChart(
    bars.map((bar) => ({
      ...bar,
      label: bar.bucket === "other" ? t("term.unspecified") : `+${bar.years}`,
      name: termLabel(bar.bucket),
    })),
    { subtitle: t("chart.subtitle", { laws: plural("unit.law", app.results.length) }), category: t("chart.colTerm") }
  );
}
