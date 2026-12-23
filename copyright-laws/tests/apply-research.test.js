// The test lives in leyes-comunes/tests/apply-research.js; this file passes what is the module's own.
import * as real from "../scripts/lib/dataset.js";
import { env } from "./helpers/apply-research-env.js";
import { P } from "./helpers/profile.js";
import { defineApplyResearch } from "../../leyes-comunes/tests/apply-research.js";

defineApplyResearch({ env, real, P });
