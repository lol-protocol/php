// The text of each active-filter chip (registered as hooks.chipLabel).
import { t } from "../translations/i18n.js";
import { flagLabel, regionLabel, sourceLabel } from "../lib/view.js";
import { termLabel } from "./names.js";
import { unitName } from "./unit.js";

export function chipLabel(chip) {
  switch (chip.facet) {
    case "country":
      return t("chip.country", { value: unitName(chip.value) });
    case "region":
      return regionLabel(chip.value);
    case "treaty":
      return t("chip.treaty", { value: chip.value });
    case "term":
      return t("chip.term", { value: termLabel(chip.value) });
    case "source":
      return t("chip.source", { value: sourceLabel(chip.value) });
    case "flag":
      return t("chip.flag", { value: flagLabel(chip.value) });
    default:
      return t("chip.ptype", { value: chip.value });
  }
}
