// The bars of the chart of laws.
import { bucketYears, byTerm } from "./term.js";

/**
 * One bar per protection-term bucket. Buckets come from the whole dataset
 * (`allRows`) so the axis stays put while filters change; filtered-out buckets
 * simply drop to zero.
 */
export function buildChartBars(rows, allRows = rows) {
  const buckets = [...new Set(allRows.map((row) => row.termBucket))].sort(byTerm);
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
