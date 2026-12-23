// The text of the chips of the filters both modules have; each one's chip-label.js adds its own.
import { MEMBERSHIP } from "../lib/domain.js";
import { t } from "../translations/i18n.js";
import { flagLabel, regionLabel, sourceLabel } from "../lib/view.js";
import { unitName } from "./unit.js";

const LABELS = {
  country: (value) => t("chip.country", { value: unitName(value) }),
  region: regionLabel,
  [MEMBERSHIP.id]: (value) => t(`chip.${MEMBERSHIP.id}`, { value }),
  source: (value) => t("chip.source", { value: sourceLabel(value) }),
  flag: (value) => t("chip.flag", { value: flagLabel(value) }),
};

/** `own` has the module's own filters: { facet: (value) => text }. */
export const chipText = (chip, own) => ({ ...LABELS, ...own })[chip.facet](chip.value);
