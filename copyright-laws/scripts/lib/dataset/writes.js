// What to write to disk (and what is left over there) for a set of built artifacts (the code is shared).
import { createWrites } from "../../../../leyes-comunes/dataset-core.js";
import { COLUMNS, DATA_DIR, MODULE } from "./constants.js";

export const { planWrites, findOrphans } = createWrites({ bundleKey: "jurisdictions", COLUMNS, DATA_DIR, MODULE });
