// The side-by-side comparison of the picked laws.
import { t } from "../../translations/i18n.js";
import { COMPARE_CRITERIA } from "../domain.js";
import { pickedRows } from "./selection.js";
import { fieldSourceHtml } from "./source.js";
import { $, app, esc, hooks, scrollBehavior } from "./state.js";
import { NOT_SPECIFIED, dateHtml, valueHtml } from "./values.js";

export function renderComparison() {
  const section = $("comparisonSection");
  if (section.hidden) return;
  const picked = pickedRows();
  if (new Set(picked.map((row) => row.tld)).size < 2) {
    section.hidden = true;
    return;
  }
  const head = picked
    .map((row) => `<th scope="col">${esc(row.country_name)}<br /><small>${esc(row.law_name)}</small></th>`)
    .join("");
  const cell = (criterion, row) => {
    const value = row[criterion] ?? "";
    if (hooks.listCriteria[criterion]) {
      const items = value.split("/").filter(Boolean);
      return items.length
        ? `<span class="badge-list">${items.map((v) => `<span class="badge${criterion.endsWith("_not") || criterion.endsWith("not_party") ? " badge-outline" : ""}" title="${esc(hooks.listCriteria[criterion](v))}">${esc(v)}</span>`).join("")}</span>`
        : valueHtml("");
    }
    return (/_date$/.test(criterion) && value ? dateHtml(value) : valueHtml(value)) + fieldSourceHtml(row.sources[criterion]);
  };
  let differing = 0;
  const body = COMPARE_CRITERIA.map((criterion) => {
    const values = picked.map((row) => String(row[criterion] ?? "").trim());
    if (values.every((v) => NOT_SPECIFIED.test(v))) return ""; // nothing to compare
    const differs = new Set(values.map((v) => v.toLowerCase())).size > 1;
    if (differs) differing++;
    return `
      <tr class="${differs ? "is-diff" : "is-same"}">
        <th scope="row">${esc(t(`compare.${criterion}`))}</th>
        ${picked.map((row) => `<td>${cell(criterion, row)}</td>`).join("")}
      </tr>`;
  }).join("");
  $("comparisonResults").innerHTML = `
    <p class="comparison-tools">
      <label class="check"><input type="checkbox" id="onlyDiff"${app.onlyDiff ? " checked" : ""} /> <span>${esc(
        t("compare.onlyDiff", { count: differing })
      )}</span></label>
    </p>
    <table class="comparison-table${app.onlyDiff ? " only-diff" : ""}">
      <thead><tr><th scope="col">${esc(t("compare.criterion"))}</th>${head}</tr></thead>
      <tbody>${body}</tbody>
    </table>`;
}

export function handleCompare() {
  const picked = pickedRows();
  if (new Set(picked.map((row) => row.tld)).size < 2) {
    alert(t("compare.needTwo"));
    return;
  }
  const section = $("comparisonSection");
  section.hidden = false;
  renderComparison();
  section.scrollIntoView({ block: "start", behavior: scrollBehavior() });
}
