// Shared by the sources tests: a sandbox copy of the data and the fixtures they use.
import * as real from "../../scripts/lib/dataset.js";
import { makeSandbox } from "../../../leyes-comunes/tests/helpers/sandbox.js";
import { createSources } from "../../../leyes-comunes/sources-core.js";

/** A copy of the data in a temporary folder, so the test never touches the real CSVs. */
export function sandbox() {
  const { dir, master, dataset } = makeSandbox(real, "sources");
  return { dir, master, dataset, run: createSources({ dataset }) };
}
