// Which row a side-file entry belongs to, and which source a value has.

/** The row a side-file entry belongs to: same law name, or the only law of the country when law_name is empty. */
export function findLaw(records, code, lawName) {
  const laws = records.filter((r) => r.country_code === code);
  if (lawName) return laws.find((r) => r.law_name === lawName) ?? null;
  return laws.length === 1 ? laws[0] : null;
}

/** Position in `sources` of the source of one value of `law` (-1 when it has none). */
export const findSourceIndex = (sources, records, law, field) =>
  sources.findIndex((s) => s.country_code === law.country_code && s.field === field && findLaw(records, s.country_code, s.law_name) === law);

/** The law_name a new source of `law` carries: empty when it is the only law of its country. */
export const sourceLawName = (records, law) => (findLaw(records, law.country_code, "") ? "" : law.law_name);

/**
 * Sets the source of one value of `law` in `sources`: replaces the one it has (which keeps how it names the law) or adds
 * it. Returns the source as stored, and whether it replaced another.
 */
export function setSource(sources, records, law, { field, url, confidence, checked }) {
  const index = findSourceIndex(sources, records, law, field);
  const law_name = sources[index]?.law_name ?? sourceLawName(records, law);
  const source = { country_code: law.country_code, law_name, field, url, confidence, checked };
  if (index >= 0) sources[index] = source;
  else sources.push(source);
  return { source, replaced: index >= 0 };
}
