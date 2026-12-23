// The test lives in leyes-comunes/tests/cache-texts-fields.js; this file passes what is the module's own.
import { index, readIndex, php, run, skip } from "./helpers/cache-texts-env.js";
import * as live from "./helpers/cache-texts-env.js";
import { P } from "./helpers/profile.js";
import { defineCacheTextsFields } from "../../leyes-comunes/tests/cache-texts-fields.js";

defineCacheTextsFields({ index, readIndex, php, run, skip, live, P });
