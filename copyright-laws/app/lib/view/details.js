// The card details, the search-scope select and the checkbox facets.
import { t } from "../../translations/i18n.js";
import { DETAIL_FIELDS, SEARCH_SCOPES } from "../domain.js";
import { historyHtml } from "./history.js";
import { fieldSourceHtml } from "./source.js";
import { $, app, esc } from "./state.js";
import { dateHtml, fieldLabel, valueHtml } from "./values.js";

export function lawDetailsHtml(row, open) {
  // The law's name sits in <summary>, where a link is not allowed: its source goes in the list.
  const fields = row.sources.law_name ? ["law_name", ...DETAIL_FIELDS] : DETAIL_FIELDS;
  const items = fields.map((field) => {
    const value = row[field] ?? "";
    const shown = /_date$/.test(field) && value ? dateHtml(value) : valueHtml(value);
    return `<div><dt>${esc(fieldLabel(field))}</dt><dd>${shown}${fieldSourceHtml(row.sources[field])}</dd></div>`;
  }).join("");
  return `
    <details class="law-details"${open ? " open" : ""}>
      <summary>${esc(t("card.details", { law: row.law_name }))}</summary>
      <dl class="detail-grid">${items}</dl>
      ${historyHtml(row)}
    </details>`;
}

export function renderScopeSelect() {
  $("scope").innerHTML = SEARCH_SCOPES.map(
    (scope) => `<option value="${esc(scope.id)}">${esc(t(`scope.${scope.id}`))}</option>`
  ).join("");
  $("scope").value = app.state.scope;
}

export function checkboxFacet(id, legendKey, options, labelFor, { hintKey, titleFor } = {}) {
  const items = options
    .map(
      ({ value, count }) => `
      <label class="check"${titleFor ? ` title="${esc(titleFor(value))}"` : ""}>
        <input type="checkbox" name="${id}" value="${esc(value)}" />
        <span>${esc(labelFor(value))}</span> <span class="count">(${count})</span>
      </label>`
    )
    .join("");
  const hint = hintKey ? `<small class="field-hint">${esc(t(hintKey))}</small>` : "";
  return `
    <fieldset class="facet" data-facet="${id}">
      <legend>${esc(t(legendKey))}</legend>${hint}
      <div class="facet-options">${items}</div>
    </fieldset>`;
}
