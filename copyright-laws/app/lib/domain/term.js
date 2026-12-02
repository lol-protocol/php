// Terms of protection ("life + 70 years") and their buckets.

const LIFE_TERM = /life\s*\+\s*(\d+)\s*years?/i;

/** "Author's life + 70 years (EU harmonized)" → 70; anything else → null. */
export function parseLifeTerm(text) {
  const match = LIFE_TERM.exec(text ?? "");
  return match ? Number(match[1]) : null;
}

export const termBucket = (years) => (years == null ? "other" : `life-${years}`);

export const bucketYears = (bucket) => (bucket.startsWith("life-") ? Number(bucket.slice(5)) : Infinity);
