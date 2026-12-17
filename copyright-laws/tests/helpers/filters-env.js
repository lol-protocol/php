// The filtering tests' shared data (synthetic and real), built by the factory in leyes-comunes/tests.
import { readFileSync } from "node:fs";
import * as data from "../../app/lib/data.js";
import * as domain from "../../app/lib/domain.js";
import * as filters from "../../app/lib/filters.js";
import { makeFiltersEnv } from "../../../leyes-comunes/tests/filters/env.js";

export const bundle = JSON.parse(readFileSync(new URL("../../jurisdictions/built/index.json", import.meta.url), "utf-8"));
export { filters, domain };
export const env = makeFiltersEnv({ filters, data, domain, bundle });
export const { config, rows, ids, count, facet } = env;
export const hydrated = env.data;
