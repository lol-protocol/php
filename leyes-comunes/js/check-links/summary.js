// The summary of a run of check-links.
import { appendStepSummary } from "../step-summary.js";

export function writeStepSummary({ unit, urls, broken, warnings }) {
  const row = (r) => `| ${r.laws.join("<br>")} | ${r.url} | ${r.detail} |`;
  const lines = [`### Reference links (${unit} data)`, "", `${urls.length} checked: ${broken.length} broken, ${warnings.length} warnings.`, ""];
  if (broken.length || warnings.length) {
    lines.push("| Law | URL | Problem |", "| --- | --- | --- |", ...broken.map(row), ...warnings.map(row), "");
  }
  appendStepSummary(lines);
}
