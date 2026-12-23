// The test lives in leyes-comunes/tests/twin-constants.js; this file passes what is the module's own.
import * as domain from "../app/lib/domain.js";
import * as util from "../app/lib/util.js";
import * as real from "../scripts/lib/dataset.js";
import { defineTwinConstants } from "../../leyes-comunes/tests/twin-constants.js";

defineTwinConstants({ app: { ...domain, ...util }, real });
