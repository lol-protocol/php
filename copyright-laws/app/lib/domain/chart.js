// The bars of the chart of laws.
import { bucketYears, termBucket } from "./term.js";

/**
 * One bar per protection-term bucket. Buckets come from the whole dataset
 * (`allRows`) so the axis stays put while filters change; filtered-out buckets
 * simply drop to zero.
 */
export function buildChartBars(rows, allRows = rows) {
  const buckets = [...new Set(allRows.map((row) => row.termBucket))].sort((a, b) => {
    const x = bucketYears(a);
    const y = bucketYears(b);
    return x === y ? 0 : x < y ? -1 : 1;
  });
  const grouped = new Map(buckets.map((bucket) => [bucket, []]));
  for (const row of rows) grouped.get(row.termBucket)?.push(row);
  return buckets.map((bucket) => ({
    key: bucket,
    bucket,
    years: bucketYears(bucket),
    value: grouped.get(bucket).length,
    items: grouped.get(bucket).map((row) => ({ primary: row.country_name, secondary: row.law_name })),
  }));
}
