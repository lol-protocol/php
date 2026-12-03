// The bars of the chart of laws.

/** One bar per calendar year (zero years included) so the axis is a true time scale. */
export function buildChartBars(rows) {
  const byYear = new Map();
  for (const row of rows) {
    if (!byYear.has(row.effectiveYear)) byYear.set(row.effectiveYear, []);
    byYear.get(row.effectiveYear).push(row);
  }
  if (!byYear.size) return [];
  const years = [...byYear.keys()];
  const first = Math.min(...years);
  const last = Math.max(...years);
  const bars = [];
  for (let year = first; year <= last; year++) {
    const laws = byYear.get(year) ?? [];
    bars.push({
      key: String(year),
      label: String(year),
      value: laws.length,
      items: laws.map((r) => ({ primary: r.country_name, secondary: r.law_name })),
    });
  }
  labelAxis(bars);
  return bars;
}

// Label every Nth year so axis labels never collide; keep the first and last
// year when they are not crowded by a neighbouring label.
export function labelAxis(bars) {
  const count = bars.length;
  if (count <= 10) return bars;
  const step = count > 20 ? 5 : 2;
  const labelled = [];
  bars.forEach((bar, index) => {
    bar.showLabel = Number(bar.key) % step === 0;
    if (bar.showLabel) labelled.push(index);
  });
  for (const edge of [0, count - 1]) {
    if (bars[edge].showLabel) continue;
    const nearest = Math.min(...labelled.map((index) => Math.abs(index - edge)), Infinity);
    if (nearest >= 3) bars[edge].showLabel = true;
  }
  return bars;
}
