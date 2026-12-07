// The tests of the filtering engine and the safe-rendering helpers, shared by both modules:
// each module's tests/filters.test.js passes its own app/lib modules and the env built by filters/env.js.
import { defineFiltersSearchTests } from "./filters/search.js";
import { defineFiltersStateTests } from "./filters/state.js";
import { defineFiltersUtilTests } from "./filters/util.js";

export function defineFiltersTests(ctx) {
  defineFiltersSearchTests(ctx);
  defineFiltersStateTests(ctx);
  defineFiltersUtilTests(ctx);
}
