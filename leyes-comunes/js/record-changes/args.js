// The options of record-changes.
import { isRealDate, todayIso } from "../dataset.js";
import { parseStrict } from "../cli-args.js";

export function parseArgs(argv) {
  const options = parseStrict(argv, { since: "HEAD", date: todayIso(), check: false }, [
    ["--check", (o) => { o.check = true; }],
    [/^--since=(.+)$/, (o, m) => { o.since = m[1]; }],
    [/^--date=(\d{4}-\d{2}-\d{2})$/, (o, m) => { o.date = m[1]; }],
  ]);
  if (!isRealDate(options.date) || options.date > todayIso()) throw new Error(`--date must be a real date, not in the future, got ${options.date}`);
  return options;
}
