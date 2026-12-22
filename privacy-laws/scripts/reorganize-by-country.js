// Builds countries/built/{tld}/{info.json,laws.json,laws.csv} and countries/built/index.json
// from countries/source/privacy_laws_master.csv.
//   node scripts/reorganize-by-country.js           write generated files
//   node scripts/reorganize-by-country.js   --check   fail if generated files are stale
// The validation, the planning and the --check report are shared; see ../../leyes-comunes/js/build.js.
import * as dataset from "./lib/dataset.js";
import { createBuild } from "../../leyes-comunes/js/build.js";
import { runMain } from "../../leyes-comunes/js/run-main.js";

export const { main } = createBuild({ dataset, bundleKey: "countries", unit: "country" });

runMain(import.meta.url, main);
