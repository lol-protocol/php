// Everything that redraws the page: the static parts (per language) and the dynamic ones (per state change).
import { formatDate, plural, t } from "../translations/i18n.js";
import { CONFIG, UNIT } from "../lib/domain.js";
import { filterRows } from "../lib/filters.js";
import {
  $, app, renderChips, renderCompareButton, renderComparison, renderNews, renderScopeSelect, renderTable, writeUrl,
} from "../lib/view.js";
import { renderChart } from "./chart.js";
import { renderCountryCard } from "./country-card.js";
import { renderFacets, syncFacetControls } from "./facets.js";
import { renderSummary } from "./summary.js";

function renderFooter() {
  $("footerData").textContent = t("footer.data", {
    date: formatDate(app.data.meta.generatedAt),
    version: app.data.meta.version,
    laws: app.data.rows.length,
    countries: plural(UNIT.label, app.data.units.length),
  });
}

/** The parts that only change with the language. */
export function renderStatic() {
  renderScopeSelect();
  renderFacets();
  renderFooter();
}

/** The parts that change with the state: filter, redraw, write the URL. */
export function update() {
  app.state.q = $("q").value;
  app.results = filterRows(app.data.rows, app.state, CONFIG);

  const visible = new Set(app.results.map((row) => row.id));
  for (const id of app.selected) if (!visible.has(id)) app.selected.delete(id);

  syncFacetControls();
  renderChips();
  renderSummary();
  renderChart();
  renderTable();
  renderCountryCard();
  renderNews();
  renderCompareButton();
  renderComparison();
  writeUrl();
}
