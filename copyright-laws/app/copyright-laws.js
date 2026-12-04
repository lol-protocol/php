// Entry point: loads the data, wires the pieces in page/ together and draws the page.
// The code lives in page/ (what is drawn, the events) and lib/ (shared logic and view helpers).
import { bindLanguageSelect, initLanguage, onLanguageChange, t } from "./translations/i18n.js";
import { loadBundle } from "./lib/data.js";
import { CONFIG, enrichRow, FACETS } from "./lib/domain.js";
import { activeFilters, buildIndex, facetOptions, pruneState, stateFromParams } from "./lib/filters.js";
import { $, app, hooks, syncTranslations } from "./lib/view.js";
import { chipLabel } from "./page/chip-label.js";
import { bindSearchEvents } from "./page/events-search.js";
import { bindTableEvents } from "./page/events-table.js";
import { renderJurisdictionList } from "./page/facets.js";
import { treatyName } from "./page/names.js";
import { rowHtml } from "./page/row.js";
import { renderStatic, update } from "./page/update.js";

// Comparison rows whose values are lists of treaties/frameworks, shown as badges with full names.
const LIST_CRITERIA = { treaties_signatory: treatyName, treaties_not_party: treatyName };
Object.assign(hooks, { chipLabel, rowHtml, listCriteria: LIST_CRITERIA });

async function init() {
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
  renderJurisdictionList();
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

init();
