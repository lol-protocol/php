// The test lives in leyes-comunes/tests/side-data-rows.js; this file passes what is the module's own.
import { env } from "./helpers/data-env.js";
import { P } from "./helpers/profile.js";
import { defineSideDataRows } from "../../leyes-comunes/tests/side-data-rows.js";

defineSideDataRows({ env, P });
