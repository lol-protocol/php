// The results line and the chart of laws per year.
import { plural, t } from "../translations/i18n.js";
import { renderBarChart } from "../lib/chart.js";
import { buildChartBars } from "../lib/domain.js";
import { $, app } from "../lib/view.js";

export function renderSummary() {
  const countries = new Set(app.results.map((row) => row.tld)).size;
  $("resultsSummary").textContent = t("results.summary", {
    shown: app.results.length,
    total: app.data.rows.length,
    countries: plural("unit.country", countries),
  });
}

const chartLabels = () => ({
  showTable: t("chart.showTable"),
  showChart: t("chart.showChart"),
  category: t("chart.colYear"),
  value: t("chart.colLaws"),
  details: t("chart.colDetails"),
  more: (count) => t("chart.more", { count }),
});

export function renderChart() {
  const host = $("chart");
  const bars = buildChartBars(app.results);
  if (!bars.length) {
    host.replaceChildren();
    return;
  }
  const first = bars[0].label;
  const last = bars[bars.length - 1].label;
  renderBarChart(host, {
    title: t("chart.title"),
    subtitle: t("chart.subtitle", {
      laws: plural("unit.law", app.results.length),
      span: first === last ? first : `${first}–${last}`,
    }),
    bars,
    formatValue: (n) => plural("unit.law", n),
    labels: chartLabels(),
    showTable: app.chartAsTable,
    onToggle: (isTable) => {
      app.chartAsTable = isTable;
    },
  });
}
