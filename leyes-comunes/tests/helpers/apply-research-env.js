// Shared by the apply-research tests: a sandbox copy of a module's data and the rows of a research file.
import { createApplyResearch } from "../../js/apply-research.js";
import { makeSandbox } from "./sandbox.js";

export const createApplyResearchEnv = ({ real, parse, ...fixtures }) => ({
  ...fixtures,
  /** A copy of the data in a temporary folder, so the test never touches the real CSVs. */
  sandbox() {
    const { master, dataset } = makeSandbox(real, "apply-research");
    return { master, run: createApplyResearch({ dataset, parse }) };
  },
  // The real data may hold rows checked today, so the tests date their own edits with today too.
  TODAY: real.todayIso(),
  facts: (code, rows) => rows.map(([field, value, conf, source = "https://example.org/src"]) => ({ code, field, value, conf, source })),
});
