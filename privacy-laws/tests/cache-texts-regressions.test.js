// The test lives in leyes-comunes/tests/cache-texts-regressions.js; this file passes what is the module's own.
import { index, index_of, php, run, skip } from "./helpers/cache-texts-env.js";
import * as live from "./helpers/cache-texts-env.js";
import { P } from "./helpers/profile.js";
import { defineCacheTextsRegressions } from "../../leyes-comunes/tests/cache-texts-regressions.js";

defineCacheTextsRegressions({ index, index_of, php, run, skip, live, P });
