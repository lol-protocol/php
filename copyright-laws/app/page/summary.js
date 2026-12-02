// The results line and the chart of laws by term of protection.
import { plural, t } from "../translations/i18n.js";
import { renderBarChart } from "../lib/chart.js";
import { buildChartBars } from "../lib/domain.js";
import { $, app } from "../lib/view.js";
import { termLabel } from "./names.js";

export function renderSummary() {
  const jurisdictions = new Set(app.results.map((row) => row.tld)).size;
  $("resultsSummary").textContent = t("results.summary", {
    shown: app.results.length,
    total: app.data.rows.length,
    countries: plural("unit.jurisdiction", jurisdictions),
  });
}

const chartLabels = () => ({
  showTable: t("chart.showTable"),
  showChart: t("chart.showChart"),
  category: t("chart.colTerm"),
  value: t("chart.colLaws"),
  details: t("chart.colDetails"),
  more: (count) => t("chart.more", { count }),
});

export function renderChart() {
  const host = $("chart");
  if (!app.results.length) {
    host.replaceChildren();
    return;
  }
  const bars = buildChartBars(app.results, app.data.rows).map((bar) => ({
    ...bar,
    label: bar.bucket === "other" ? t("term.unspecified") : `+${bar.years}`,
    name: termLabel(bar.bucket),
  }));
  renderBarChart(host, {
    title: t("chart.title"),
    subtitle: t("chart.subtitle", { laws: plural("unit.law", app.results.length) }),
    bars,
    formatValue: (n) => plural("unit.law", n),
    labels: chartLabels(),
    showTable: app.chartAsTable,
    onToggle: (isTable) => {
      app.chartAsTable = isTable;
    },
  });
}
