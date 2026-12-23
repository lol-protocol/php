// The filter panel: built when the language changes, kept in step with the state on every update.
import { FACETS } from "../lib/domain.js";
import { $, app, checkboxFacet } from "../lib/view.js";
import { checkedValues, flagFacet, membershipFacet, regionFacet, sourceFacet, syncCheckboxes } from "./facet-panel.js";
import { termLabel } from "./names.js";

/** Puts what a control of the panel says into the state. */
export function readFacetControl({ name }) {
  if (app.state.facets[name]) app.state.facets[name] = checkedValues(name);
}

export const syncFacetControls = () => syncCheckboxes(FACETS.map((facet) => facet.id));

export function renderFacets() {
  const parts = [
    regionFacet(),
    membershipFacet(),
    checkboxFacet("term", "filters.term", app.options.term, termLabel),
    sourceFacet(),
    flagFacet(),
  ];
  // A filter with a single possible value cannot narrow anything, so it stays hidden
  // until the dataset has a second protection type (related rights, database rights…).
  if (app.options.ptype.length > 1) {
    parts.push(checkboxFacet("ptype", "filters.ptype", app.options.ptype, (v) => v));
  }
  $("facets").innerHTML = parts.join("");
  syncFacetControls();
}
