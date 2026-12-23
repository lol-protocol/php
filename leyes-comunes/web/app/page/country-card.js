// The card shown when the results are the laws of one country.
import { formatDate, t } from "../translations/i18n.js";
import { unitFileUrl } from "../lib/data.js";
import { MEMBERSHIP, UNIT } from "../lib/domain.js";
import { $, app, completenessText, esc, lawDetailsHtml, pendingHtml, regionLabel, sourceDetail } from "../lib/view.js";
import { memberName, unitOf } from "./unit.js";

const badgeList = (list, extraClass = "") =>
  list.length
    ? list.map((id) => `<span class="badge${extraClass}" title="${esc(memberName(id))}">${esc(id)}</span>`).join("")
    : "—";

/** The memberships the laws of one country take part in, those they explicitly do not, and those nobody has confirmed. */
function membershipGroups(laws) {
  const { order, lists } = MEMBERSHIP;
  const rank = (id) => order.indexOf(id);
  const yes = [...new Set(laws.flatMap((row) => row[lists.yes]))].sort((a, b) => rank(a) - rank(b));
  const no = order.filter((id) => !yes.includes(id) && laws.some((row) => row[lists.no].includes(id)));
  return { yes, no, unconfirmed: order.filter((id) => !yes.includes(id) && !no.includes(id)) };
}

const cell = (key, html) => `<div><dt>${esc(t(key))}</dt><dd>${html}</dd></div>`;

export function renderCountryCard() {
  const host = $("countryCard");
  const tlds = [...new Set(app.results.map((row) => row.tld))];
  if (tlds.length !== 1) {
    host.hidden = true;
    host.replaceChildren();
    return;
  }
  const unit = unitOf(tlds[0]);
  const laws = app.data.rows.filter((row) => row.tld === unit.tld);
  const { yes, no, unconfirmed } = membershipGroups(laws);
  const notes = [...new Set(laws.map((row) => row.notes).filter(Boolean))];
  host.hidden = false;
  host.innerHTML = `
    <h2>${esc(unit.name)} <span class="badge">${esc(unit.code)}</span></h2>
    <dl class="card-grid">
      ${cell("card.region", esc(regionLabel(unit.region)))}
      ${cell("card.laws", unit.lawCount)}
      <div><dt>${esc(t(MEMBERSHIP.labels.yes))}</dt><dd class="badge-list">${badgeList(yes)}</dd></div>
      <div><dt>${esc(t(MEMBERSHIP.labels.no))}</dt><dd class="badge-list">${badgeList(no, " badge-outline")}</dd></div>
      ${cell("card.unconfirmed", unconfirmed.length ? esc(unconfirmed.join(", ")) : "—")}
      ${cell("card.folder", `<code>${UNIT.many}/built/${esc(unit.tld)}/</code>`)}
      ${cell("card.source", laws.map((row) => esc(sourceDetail(row))).join("<br>"))}
      ${cell("card.completeness", laws.map((row) => esc(completenessText(row))).join("<br>"))}
      ${cell("card.updated", esc(formatDate(app.data.meta.generatedAt)))}
    </dl>
    ${notes.length ? `<p class="card-notes"><strong>${esc(t("card.notes"))}:</strong> ${esc(notes.join(" · "))}</p>` : ""}
    ${laws.map(pendingHtml).join("")}
    ${laws.map((row) => lawDetailsHtml(row, laws.length === 1)).join("")}
    <p class="card-links">
      <a href="${esc(unitFileUrl(unit.tld, "laws.json"))}" download>${esc(t("card.json"))}</a>
      <a href="${esc(unitFileUrl(unit.tld, "laws.csv"))}" download>${esc(t("card.csv"))}</a>
    </p>`;
}
