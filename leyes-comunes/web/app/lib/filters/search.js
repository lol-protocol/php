// Tokenised multi-field search: the query, the matcher, the per-scope index.
import { normalize } from "../util.js";

const SHORT_TOKEN = 2;

/** Split a query into normalised tokens; "quoted phrases" stay together. */
export function tokenize(query) {
  const tokens = [];
  for (const m of String(query ?? "").matchAll(/"([^"]+)"|(\S+)/g)) {
    const raw = (m[1] ?? m[2].replace(/"/g, "")).trim();
    const token = normalize(raw).replace(/\s+/g, " ");
    if (token) tokens.push(token);
  }
  return tokens;
}

const escapeRegExp = (s) => s.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");

// One- and two-letter tokens ("us", "br") match whole words only, otherwise
// they would hit half of the dataset ("Russia", "business", "Brazilian"…).
export function makeMatcher(token) {
  if (token.length <= SHORT_TOKEN) {
    const re = new RegExp(
      `(^|[^\\p{L}\\p{N}])${escapeRegExp(token)}($|[^\\p{L}\\p{N}])`,
      "u"
    );
    return (haystack) => re.test(haystack);
  }
  return (haystack) => haystack.includes(token);
}

/** Precompute one normalised haystack per search scope on every row. */
export function buildIndex(rows, config) {
  for (const row of rows) {
    row._hay = {};
    for (const scope of config.searchScopes) {
      row._hay[scope.id] = normalize(scope.fields.map((f) => row[f]).join(" | "));
    }
  }
  return rows;
}
