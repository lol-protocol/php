// Checks of the master CSV. What both modules check is in leyes-comunes/js/dataset/validate-records.js; the fields only
// this one has, in check-law.js.
import { createValidateRecords } from "../../../../leyes-comunes/js/dataset.js";
import { checkProtection, checkTreaties, checkLinkedResources } from "./check-law.js";
import { COLUMNS, REGIONS, REQUIRED_FIELDS } from "./constants.js";

export const validateRecords = createValidateRecords({
  columns: COLUMNS,
  regions: REGIONS,
  requiredFields: REQUIRED_FIELDS,
  curatedMayBeUnchecked: true,
  checks: [checkProtection, checkTreaties, checkLinkedResources],
});
