// The options of record-changes.
import { todayIso } from "../dataset.js";
import { parseStrict } from "../cli-args.js";

export function parseArgs(argv) {
  return parseStrict(argv, { since: "HEAD", date: todayIso(), check: false }, [
    ["--check", (o) => { o.check = true; }],
    [/^--since=(.+)$/, (o, m) => { o.since = m[1]; }],
    [/^--date=(\d{4}-\d{2}-\d{2})$/, (o, m) => { o.date = m[1]; }],
  ]);
}
