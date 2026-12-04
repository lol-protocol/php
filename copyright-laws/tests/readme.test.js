// The test lives in leyes-comunes/tests/readme.js; this file passes what is the module's own.
import { loadMaster } from "../scripts/lib/dataset.js";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";
import { P } from "./helpers/profile.js";
import { defineReadme } from "../../leyes-comunes/tests/readme.js";

defineReadme({ loadMaster, P, root: join(dirname(fileURLToPath(import.meta.url)), "..") });
