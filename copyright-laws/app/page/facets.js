// The filter panel: built when the language changes, kept in step with the state on every update.
import { FACETS } from "../lib/domain.js";
import { $, app, checkboxFacet, flagLabel, regionLabel, sourceLabel } from "../lib/view.js";
import { termLabel } from "./names.js";
import { memberName } from "./unit.js";

/** Puts what a control of the panel says into the state. */
export function readFacetControl({ name }) {
  if (!app.state.facets[name]) return;
  app.state.facets[name] = [...$("facets").querySelectorAll(`input[name="${name}"]:checked`)].map((input) => input.value);
}

export function syncFacetControls() {
  for (const facet of FACETS) {
    const selected = app.state.facets[facet.id];
    for (const input of $("facets").querySelectorAll(`input[name="${facet.id}"]`)) {
      input.checked = selected.includes(input.value);
    }
  }
  $("scope").value = app.state.scope;
}

export function renderFacets() {
  const parts = [
    checkboxFacet("region", "filters.region", app.options.region, regionLabel),
    checkboxFacet("treaty", "filters.treaty", app.options.treaty, (v) => v, {
      hintKey: "filters.treatyHint",
      titleFor: memberName,
    }),
    checkboxFacet("term", "filters.term", app.options.term, termLabel),
    checkboxFacet("source", "filters.source", app.options.source, sourceLabel, { hintKey: "filters.sourceHint" }),
  ];
  if (app.options.flag.length) parts.push(checkboxFacet("flag", "filters.flag", app.options.flag, flagLabel, { hintKey: "filters.flagHint" }));
  // A filter with a single possible value cannot narrow anything, so it stays hidden
  // until the dataset has a second protection type (related rights, database rights…).
  if (app.options.ptype.length > 1) {
    parts.push(checkboxFacet("ptype", "filters.ptype", app.options.ptype, (v) => v));
  }
  $("facets").innerHTML = parts.join("");
  syncFacetControls();
}
