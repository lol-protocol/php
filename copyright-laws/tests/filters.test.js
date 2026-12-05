// The filtering engine and the safe-rendering helpers (the tests live in leyes-comunes/tests/).
import * as util from "../app/lib/util.js";
import { defineFiltersTests } from "../../leyes-comunes/tests/filters.js";
import { env, filters } from "./helpers/filters-env.js";

defineFiltersTests({ filters, util, env });
