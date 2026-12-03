// Events of the search box, the filter panel and the chips.
import { CONFIG } from "../lib/domain.js";
import { clearFilters, emptyState, removeFilter } from "../lib/filters.js";
import { debounce } from "../lib/util.js";
import { $, app } from "../lib/view.js";
import { update } from "./update.js";

function onFacetChange(event) {
  const { name } = event.target;
  if (!app.state.facets[name]) return;
  app.state.facets[name] = [...$("facets").querySelectorAll(`input[name="${name}"]:checked`)].map((input) => input.value);
  update();
}

function onChipClick(event) {
  const remove = event.target.closest("[data-chip]");
  let focusTarget;
  if (remove) {
    const index = Number(remove.dataset.chip);
    app.state = removeFilter(app.state, CONFIG, app.chips[index]);
    // The clicked button is about to be re-rendered: hand focus to the chip that takes its place.
    focusTarget = () => $("chips").querySelector(`[data-chip="${index}"]`) ?? $("chips").querySelector("[data-clear-filters]") ?? $("q");
  } else if (event.target.closest("[data-clear-filters]")) {
    app.state = clearFilters(app.state, CONFIG);
    focusTarget = () => $("q");
  } else {
    return;
  }
  update();
  focusTarget().focus();
}

export function bindSearchEvents() {
  const applyQuery = debounce(update, 150);
  $("q").addEventListener("input", applyQuery);
  $("searchForm").addEventListener("submit", (event) => {
    event.preventDefault();
    applyQuery.flush();
  });
  $("scope").addEventListener("change", () => {
    app.state.scope = $("scope").value;
    update();
  });
  $("facets").addEventListener("change", onFacetChange);
  $("chips").addEventListener("click", onChipClick);
  $("clearBtn").addEventListener("click", () => {
    app.state = emptyState(CONFIG);
    app.selected.clear();
    $("q").value = "";
    update();
    $("q").focus();
  });
}
