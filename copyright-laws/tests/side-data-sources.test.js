// The test lives in leyes-comunes/tests/side-data-sources.js; this file passes what is the module's own.
import * as real from "../scripts/lib/dataset.js";
import { env } from "./helpers/data-env.js";
import { P } from "./helpers/profile.js";
import { defineSideDataSources } from "../../leyes-comunes/tests/side-data-sources.js";

defineSideDataSources({ real, env, P, renamed: { code: "SA", from: /Saudi Copyright Law/ } });
