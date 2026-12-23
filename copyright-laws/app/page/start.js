// Loads the data, wires the pieces in page/ together and draws the page.
// The code lives in page/ (what is drawn, the events) and lib/ (shared logic and view helpers).
import { bindLanguageSelect, initLanguage, onLanguageChange, t } from "../translations/i18n.js";
import { loadBundle } from "../lib/data.js";
import { CONFIG, FACETS, MEMBERSHIP, enrichRow } from "../lib/domain.js";
import { activeFilters, buildIndex, facetOptions, pruneState, stateFromParams } from "../lib/filters.js";
import { $, app, hooks, syncTranslations } from "../lib/view.js";
import { chipLabel } from "./chip-label.js";
import { bindSearchEvents } from "./events-search.js";
import { bindTableEvents } from "./events-table.js";
import { rowHtml } from "./row.js";
import { memberName, renderUnitList } from "./unit.js";
import { renderStatic, update } from "./update.js";

// Comparison rows whose values are lists of treaties/frameworks, shown as badges with full names.
const LIST_CRITERIA = { [MEMBERSHIP.columns.yes]: memberName, [MEMBERSHIP.columns.no]: memberName };
Object.assign(hooks, { chipLabel, rowHtml, listCriteria: LIST_CRITERIA });

export async function start() {
  initLanguage();
  bindLanguageSelect($("languageSelect"));

  try {
    app.data = await loadBundle(enrichRow);
  } catch (error) {
    console.error(error);
    $("status").textContent = t("status.error");
    $("status").hidden = false;
    return;
  }

  await syncTranslations();
  buildIndex(app.data.rows, CONFIG);
  app.options = Object.fromEntries(FACETS.map((facet) => [facet.id, facetOptions(app.data.rows, facet)]));
  app.state = pruneState(stateFromParams(new URLSearchParams(location.search), CONFIG), CONFIG, app.data.rows);

  $("q").value = app.state.q;
  renderUnitList();
  renderStatic();
  bindSearchEvents();
  bindTableEvents();
  update();
  $("advanced").open = matchMedia("(min-width: 769px)").matches || activeFilters(app.state, CONFIG).length > 0;

  onLanguageChange(async () => {
    await syncTranslations();
    renderStatic();
    update();
  });
}
