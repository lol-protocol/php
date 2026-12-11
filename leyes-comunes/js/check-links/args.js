// The command line of check-links.
export function parseArgs(argv) {
  const options = { only: [], json: null, csv: undefined, timeoutMs: 15_000, concurrency: 4, sources: true };
  for (const arg of argv) {
    let m;
    if (arg === "--no-sources") options.sources = false;
    else if ((m = arg.match(/^--only=(.+)$/))) options.only = m[1].split(",").map((s) => s.trim().toLowerCase()).filter(Boolean);
    else if ((m = arg.match(/^--json=(.+)$/))) options.json = m[1];
    else if ((m = arg.match(/^--csv=(.+)$/))) options.csv = m[1];
    else if ((m = arg.match(/^--timeout=(\d{1,3})$/))) options.timeoutMs = Number(m[1]) * 1000;
    else if ((m = arg.match(/^--concurrency=(\d{1,2})$/))) options.concurrency = Math.max(1, Number(m[1]));
    else throw new Error(`unknown option ${arg}`);
  }
  return options;
}
