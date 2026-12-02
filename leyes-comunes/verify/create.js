// createVerify({ dataset, parse }): plan(), apply() and main() bound to one project.
import { createApplyResearch } from "../apply-research-core.js";
import { makeApply } from "./apply.js";
import { makeMain } from "./cli.js";
import { planVerification } from "./plan.js";

export function createVerify({ dataset, parse }) {
  const applier = createApplyResearch({ dataset, parse });
  const apply = makeApply({ applier, parse });

  return { plan: (options) => planVerification({ dataset, ...options }), apply, main: makeMain({ dataset, apply }) };
}
