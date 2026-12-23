// The filtering engine and the safe-rendering helpers (the tests live in leyes-comunes/tests/).
import * as chart from "../app/lib/chart.js";
import * as util from "../app/lib/util.js";
import { defineFiltersTests } from "../../leyes-comunes/tests/filters.js";
import { bundle, env, filters } from "./helpers/filters-env.js";
import { P } from "./helpers/profile.js";

defineFiltersTests({ filters, util, chart, env, bundle, bundleKey: P.bundleKey });
