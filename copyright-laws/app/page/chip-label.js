// The text of each active-filter chip (registered as hooks.chipLabel).
import { t } from "../translations/i18n.js";
import { chipText } from "./chip-common.js";
import { termLabel } from "./names.js";

export const chipLabel = (chip) =>
  chipText(chip, {
    term: (value) => t("chip.term", { value: termLabel(value) }),
    ptype: (value) => t("chip.ptype", { value }),
  });
