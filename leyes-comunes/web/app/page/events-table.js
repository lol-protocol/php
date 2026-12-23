// Events of the results table, the recent changes, the selection and the comparison.
import { $, app, handleCompare, renderCompareButton, scrollBehavior, syncSelectAll } from "../lib/view.js";
import { handleExport } from "./export.js";
import { update } from "./update.js";

/** Shows one country's card; the clicked button is re-rendered, so focus moves to the card it opened. */
function openCountry(tld) {
  app.state.country = tld;
  update();
  $("countryCard").focus({ preventScroll: true });
  $("countryCard").scrollIntoView({ block: "start", behavior: scrollBehavior() });
}

function onSelectAll(event) {
  for (const row of app.results) {
    if (event.target.checked) app.selected.add(row.id);
    else app.selected.delete(row.id);
  }
  for (const box of $("lawsTableBody").querySelectorAll("input[data-id]")) {
    box.checked = event.target.checked;
  }
  syncSelectAll();
  renderCompareButton();
}

export function bindTableEvents() {
  $("lawsTableBody").addEventListener("change", (event) => {
    const box = event.target.closest("input[data-id]");
    if (!box) return;
    if (box.checked) app.selected.add(box.dataset.id);
    else app.selected.delete(box.dataset.id);
    syncSelectAll();
    renderCompareButton();
  });
  $("lawsTableBody").addEventListener("click", (event) => {
    const button = event.target.closest("[data-country]");
    if (button) openCountry(button.dataset.country);
  });
  $("newsList").addEventListener("click", (event) => {
    const button = event.target.closest("[data-news-country]");
    if (button) openCountry(button.dataset.newsCountry);
  });
  $("selectAll").addEventListener("change", onSelectAll);
  $("compareBtn").addEventListener("click", handleCompare);
  $("exportBtn").addEventListener("click", handleExport);
  $("comparisonResults").addEventListener("change", (event) => {
    if (event.target.id !== "onlyDiff") return;
    app.onlyDiff = event.target.checked;
    $("comparisonResults").querySelector(".comparison-table").classList.toggle("only-diff", app.onlyDiff);
  });
  $("closeComparison").addEventListener("click", () => {
    $("comparisonSection").hidden = true;
    $("compareBtn").focus();
  });
}
