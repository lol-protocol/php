// The test lives in leyes-comunes/tests/sources-2.js; this file passes what is the module's own.
import * as real from "../scripts/lib/dataset.js";
import { sandbox } from "./helpers/sources-env.js";
import { P } from "./helpers/profile.js";
import { defineSources2 } from "../../leyes-comunes/tests/sources-2.js";

defineSources2({ real, sandbox, P });
