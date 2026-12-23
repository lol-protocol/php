// The parts of the filter panel both modules have; each one's facets.js places them and adds its own.
import { MEMBERSHIP } from "../lib/domain.js";
import { $, app, checkboxFacet, flagLabel, regionLabel, sourceLabel } from "../lib/view.js";
import { memberName } from "./unit.js";

const boxes = (name, checked = "") => [...$("facets").querySelectorAll(`input[type="checkbox"][name="${name}"]${checked}`)];

/** The values ticked in a filter of checkboxes. */
export const checkedValues = (name) => boxes(name, ":checked").map((input) => input.value);

/** Ticks in each filter of checkboxes what the state says, and picks the search scope. */
export function syncCheckboxes(names) {
  for (const name of names) {
    for (const input of boxes(name)) input.checked = app.state.facets[name].includes(input.value);
  }
  $("scope").value = app.state.scope;
}

// A filter with no options cannot narrow anything, so it stays hidden.
const whenAny = (id, labelFor, extra) => (app.options[id].length ? checkboxFacet(id, `filters.${id}`, app.options[id], labelFor, extra) : "");

export const regionFacet = () => whenAny("region", regionLabel);
export const membershipFacet = () => whenAny(MEMBERSHIP.id, (id) => id, { hintKey: `filters.${MEMBERSHIP.id}Hint`, titleFor: memberName });
export const sourceFacet = () => whenAny("source", sourceLabel, { hintKey: "filters.sourceHint" });
export const flagFacet = () => whenAny("flag", flagLabel, { hintKey: "filters.flagHint" });
