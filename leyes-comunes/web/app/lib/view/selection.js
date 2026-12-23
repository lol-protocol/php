// Which rows are picked for comparison, and the URL that mirrors the filters.
import { getLanguage, t } from "../../translations/i18n.js";
import { CONFIG } from "../domain.js";
import { stateToParams } from "../filters.js";
import { $, app } from "./state.js";

export function syncSelectAll() {
  const picked = app.results.filter((row) => app.selected.has(row.id)).length;
  const box = $("selectAll");
  box.checked = app.results.length > 0 && picked === app.results.length;
  box.indeterminate = picked > 0 && picked < app.results.length;
}

export function renderCompareButton() {
  const count = app.selected.size;
  $("compareBtn").textContent = count ? t("btn.compareCount", { count }) : t("btn.compare");
}

export function pickedRows() {
  return app.results.filter((row) => app.selected.has(row.id));
}

export function writeUrl() {
  const params = stateToParams(app.state, CONFIG);
  if (app.urlHasLang) params.set("lang", getLanguage());
  const query = params.toString();
  history.replaceState(null, "", query ? `?${query}` : location.pathname);
}
