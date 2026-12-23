// The filter panel: built when the language changes, kept in step with the state on every update.
import { t } from "../translations/i18n.js";
import { $, app, esc } from "../lib/view.js";
import { checkedValues, flagFacet, membershipFacet, regionFacet, sourceFacet, syncCheckboxes } from "./facet-panel.js";

const CHECKBOXES = ["region", "framework", "source", "flag"];

function readYear(name) {
  const value = $("facets").querySelector(`[name="${name}"]`).value.trim();
  return /^\d{4}$/.test(value) ? Number(value) : null;
}

/** Puts what a control of the panel says into the state. */
export function readFacetControl({ name, value }) {
  const { facets } = app.state;
  if (CHECKBOXES.includes(name)) {
    facets[name] = checkedValues(name);
  } else if (name === "year-from" || name === "year-to") {
    let from = readYear("year-from");
    let to = readYear("year-to");
    if (from != null && to != null && from > to) [from, to] = [to, from];
    facets.year = { from, to };
  } else if (name === "language") {
    facets.language = value;
  }
}

export function syncFacetControls() {
  const { year, language } = app.state.facets;
  const facets = $("facets");
  syncCheckboxes(CHECKBOXES);
  facets.querySelector('[name="year-from"]').value = year.from ?? "";
  facets.querySelector('[name="year-to"]').value = year.to ?? "";
  facets.querySelector('[name="language"]').value = language;
}

function yearRange({ min, max }) {
  return `<fieldset class="facet">
      <legend>${esc(t("filters.year"))}</legend>
      <div class="range-inputs">
        <label>${esc(t("filters.yearFrom"))}
          <input type="number" name="year-from" min="${min}" max="${max}" placeholder="${min}" inputmode="numeric" />
        </label>
        <label>${esc(t("filters.yearTo"))}
          <input type="number" name="year-to" min="${min}" max="${max}" placeholder="${max}" inputmode="numeric" />
        </label>
      </div>
    </fieldset>`;
}

export function renderFacets() {
  const languages = app.options.language
    .map(({ value, count }) => `<option value="${esc(value)}">${esc(value)} (${count})</option>`)
    .join("");
  $("facets").innerHTML = `
    ${regionFacet()}
    ${membershipFacet()}
    ${sourceFacet()}
    ${flagFacet()}
    ${yearRange(app.options.year)}
    <div class="facet">
      <label for="f-language">${esc(t("filters.language"))}</label>
      <select id="f-language" name="language">
        <option value="">${esc(t("filters.anyLanguage"))}</option>${languages}
      </select>
    </div>`;
  syncFacetControls();
}
