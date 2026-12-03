// The options of record-changes.
import { todayIso } from "../dataset-core.js";

export function parseArgs(argv) {
  const options = { since: "HEAD", date: todayIso(), check: false };
  for (const arg of argv) {
    let m;
    if (arg === "--check") options.check = true;
    else if ((m = arg.match(/^--since=(.+)$/))) options.since = m[1];
    else if ((m = arg.match(/^--date=(\d{4}-\d{2}-\d{2})$/))) options.date = m[1];
    else throw new Error(`unknown option ${arg}`);
  }
  return options;
}
