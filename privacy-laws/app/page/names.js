// How the page writes a range of years.
export function formatRange({ from, to }) {
  if (from != null && to != null) return `${from}–${to}`;
  return from != null ? `≥ ${from}` : `≤ ${to}`;
}
