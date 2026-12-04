// The command line of verify: plan and apply.
import { planVerification } from "./plan.js";
import { writePlan } from "./prompt.js";

export function makeMain({ dataset, apply }) {
  function main(argv = process.argv.slice(2)) {
    const option = (name) => argv.find((a) => a.startsWith(`--${name}=`))?.slice(name.length + 3);
    const list = (name) => (option(name) ?? "").split(",").map((s) => s.trim().toLowerCase()).filter(Boolean);
    const [command] = argv.filter((a) => !a.startsWith("--"));
    const dir = option("out") ?? option("from");
    if (command === "plan" && dir) {
      const plan = planVerification({ dataset, skip: list("skip"), only: list("only"), limit: Number(option("limit")) || Infinity, curated: argv.includes("--curated") });
      const solo = writePlan(plan, dir, { texts: option("texts") ?? undefined, project: dataset.MODULE });
      const total = plan.reduce((n, c) => n + c.values.length, 0);
      console.log(`${plan.length} countries, ${total} unconfirmed values → ${dir}/tasks and ${dir}/PROMPT.md`);
      console.log(`Workflow "Leyes - textos de las fuentes", \`solo\` (and tick \`campos\`):\n${solo}`);
      return 0;
    }
    if (command === "apply" && dir) {
      const report = apply({ dir, min: option("min") ?? "medium", write: !argv.includes("--dry") });
      console.log(`${argv.includes("--dry") ? "Would patch" : "Patched"} ${report.patched.length} law(s) from ${report.files} file(s); ${report.empty.length} without findings, ${report.skipped.length} skipped`);
      for (const p of report.patched) console.log(`  ~ ${p.code} ${p.law}: ${p.fields.join(", ")}`);
      for (const s of report.skipped) console.log(`  ! ${s.code} skipped: ${s.why}`);
      if (report.patched.length && !argv.includes("--dry")) console.log("Now run: npm run translations -- --missing=spa (and the other languages), npm run build, npm run changes");
      return 0;
    }
    console.log("Usage: npm run verify -- plan --out=<dir> [--only=us,ca] [--skip=us] [--limit=25] [--curated] [--texts=<folder with the downloaded texts>]");
    console.log("       npm run verify -- apply --from=<dir> [--min=medium|high] [--dry]");
    return command ? 2 : 0;
  }

  return main;
}
