// Draws the chart of laws in its place; each module's chart.js gives the bars and the texts that differ.
import { plural, t } from "../translations/i18n.js";
import { renderBarChart } from "../lib/chart.js";
import { $, app } from "../lib/view.js";

/** `category` heads the first column of the table view; with no bars the chart is left empty. */
export function drawChart(bars, { subtitle, category }) {
  const host = $("chart");
  if (!bars.length) {
    host.replaceChildren();
    return;
  }
  renderBarChart(host, {
    title: t("chart.title"),
    subtitle,
    bars,
    formatValue: (n) => plural("unit.law", n),
    labels: {
      showTable: t("chart.showTable"),
      showChart: t("chart.showChart"),
      category,
      value: t("chart.colLaws"),
      details: t("chart.colDetails"),
      more: (count) => t("chart.more", { count }),
    },
    showTable: app.chartAsTable,
    onToggle: (isTable) => {
      app.chartAsTable = isTable;
    },
  });
}
