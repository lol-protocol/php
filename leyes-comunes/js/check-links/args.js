// The command line of check-links.
import { parseStrict, splitList } from "../cli-args.js";

export function parseArgs(argv) {
  const defaults = { only: [], json: null, csv: undefined, timeoutMs: 15_000, concurrency: 4, sources: true };
  return parseStrict(argv, defaults, [
    ["--no-sources", (o) => { o.sources = false; }],
    [/^--only=(.+)$/, (o, m) => { o.only = splitList(m[1]); }],
    [/^--json=(.+)$/, (o, m) => { o.json = m[1]; }],
    [/^--csv=(.+)$/, (o, m) => { o.csv = m[1]; }],
    [/^--timeout=(\d{1,3})$/, (o, m) => { o.timeoutMs = Math.max(1, Number(m[1])) * 1000; }],
    [/^--concurrency=(\d{1,2})$/, (o, m) => { o.concurrency = Math.max(1, Number(m[1])); }],
  ]);
}
