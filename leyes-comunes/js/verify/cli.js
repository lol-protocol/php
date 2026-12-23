// The command line of verify: plan and apply.
import { planVerification } from "./plan.js";
import { cliArgs } from "../cli-args.js";
import { keptLines } from "../apply-research/read.js";
import { writePlan } from "./prompt.js";

export function makeMain({ dataset, apply }) {
  function main(argv = process.argv.slice(2)) {
    const { option, list, has, dry, positional: [command] } = cliArgs(argv);
    const dir = option("out") ?? option("from");
    if (command === "plan" && dir) {
      const plan = planVerification({ dataset, skip: list("skip"), only: list("only"), limit: Number(option("limit")) || Infinity, curated: has("curated") });
      const solo = writePlan(plan, dir, { texts: option("texts") ?? undefined, project: dataset.MODULE });
      const total = plan.reduce((n, c) => n + c.values.length, 0);
      console.log(`${plan.length} countries, ${total} unconfirmed values → ${dir}/tasks and ${dir}/PROMPT.md`);
      console.log(`Workflow "Leyes - textos de las fuentes", \`solo\` (and tick \`campos\`):\n${solo}`);
      return 0;
    }
    if (command === "apply" && dir) {
      const report = apply({ dir, min: option("min") ?? "medium", write: !dry });
      console.log(`${dry ? "Would patch" : "Patched"} ${report.patched.length} law(s) from ${report.files} file(s); ${report.empty.length} without findings, ${report.skipped.length} skipped, ${report.kept.length} weak value(s) not applied`);
      for (const p of report.patched) console.log(`  ~ ${p.code} ${p.law}: ${p.fields.join(", ")}`);
      for (const s of report.skipped) console.log(`  ! ${s.code} skipped: ${s.why}`);
      for (const line of keptLines(report.kept)) console.log(line);
      if (report.patched.length && !dry) console.log("Now run: npm run translations -- --missing=spa (and the other languages), npm run build, npm run changes");
      return 0;
    }
    console.log("Usage: npm run verify -- plan --out=<dir> [--only=us,ca] [--skip=us] [--limit=25] [--curated] [--texts=<folder with the downloaded texts>]");
    console.log("       npm run verify -- apply --from=<dir> [--min=medium|high] [--dry]");
    return command ? 2 : 0;
  }

  return main;
}
