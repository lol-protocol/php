// Row checks: whitespace, required fields, code and region, one name and region per jurisdiction, no duplicates
// (the rules are shared; see leyes-comunes/js/dataset/check-identity.js).
import { createCheckIdentity } from "../../../../leyes-comunes/js/dataset.js";
import { COLUMNS, REGIONS, REQUIRED_FIELDS } from "./constants.js";

export const checkIdentity = createCheckIdentity({ columns: COLUMNS, regions: REGIONS, requiredFields: REQUIRED_FIELDS });
