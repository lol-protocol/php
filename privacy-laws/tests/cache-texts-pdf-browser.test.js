// The test lives in leyes-comunes/tests/cache-texts-pdf-browser.js; this file passes what is the module's own.
import { index, php, root, script, skip } from "./helpers/cache-texts-env.js";
import * as live from "./helpers/cache-texts-env.js";
import { P } from "./helpers/profile.js";
import { defineCacheTextsPdfBrowser } from "../../leyes-comunes/tests/cache-texts-pdf-browser.js";

defineCacheTextsPdfBrowser({ index, php, root, script, skip, live, P });
