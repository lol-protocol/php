// The files built from the master CSV: one folder per jurisdiction plus the bundle the web app loads (the code is shared).
import { createArtifacts } from "../../../../leyes-comunes/dataset-core.js";
import { COLUMNS } from "./constants.js";
import { translationDictionaries } from "./core.js";

export const { buildArtifacts } = createArtifacts({ bundleKey: "jurisdictions", COLUMNS, translationDictionaries });
