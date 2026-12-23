// The filter panel: built when the language changes, kept in step with the state on every update.
import { t } from "../translations/i18n.js";
import { $, app, checkboxFacet, esc, flagLabel, regionLabel, sourceLabel } from "../lib/view.js";
import { memberName } from "./unit.js";

function readYear(name) {
  const value = $("facets").querySelector(`[name="${name}"]`).value.trim();
  return /^\d{4}$/.test(value) ? Number(value) : null;
}

/** Puts what a control of the panel says into the state. */
export function readFacetControl({ name, value }) {
  const { facets } = app.state;
  if (name === "region" || name === "framework" || name === "source" || name === "flag") {
    facets[name] = [...$("facets").querySelectorAll(`input[name="${name}"]:checked`)].map((i) => i.value);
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
  for (const name of ["region", "framework", "source", "flag"]) {
    for (const input of facets.querySelectorAll(`input[name="${name}"]`)) {
      input.checked = app.state.facets[name].includes(input.value);
    }
  }
  facets.querySelector('[name="year-from"]').value = year.from ?? "";
  facets.querySelector('[name="year-to"]').value = year.to ?? "";
  facets.querySelector('[name="language"]').value = language;
  $("scope").value = app.state.scope;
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
  // A framework nobody takes part in yet cannot narrow anything, so the filter stays hidden.
  const frameworks = app.options.framework.length
    ? checkboxFacet("framework", "filters.framework", app.options.framework, (v) => v, {
        hintKey: "filters.frameworkHint",
        titleFor: memberName,
      })
    : "";
  $("facets").innerHTML = `
    ${checkboxFacet("region", "filters.region", app.options.region, regionLabel)}
    ${frameworks}
    ${checkboxFacet("source", "filters.source", app.options.source, sourceLabel, { hintKey: "filters.sourceHint" })}
    ${app.options.flag.length ? checkboxFacet("flag", "filters.flag", app.options.flag, flagLabel, { hintKey: "filters.flagHint" }) : ""}
    ${yearRange(app.options.year)}
    <div class="facet">
      <label for="f-language">${esc(t("filters.language"))}</label>
      <select id="f-language" name="language">
        <option value="">${esc(t("filters.anyLanguage"))}</option>${languages}
      </select>
    </div>`;
  syncFacetControls();
}
