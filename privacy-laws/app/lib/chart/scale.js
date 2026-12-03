// The y axis scale: a round maximum and a round step.
export function niceScale(max) {
  if (!(max > 0)) return { max: 1, step: 1 };
  const steps = [1, 2, 5, 10, 20, 25, 50, 100, 200, 250, 500, 1000];
  const step = steps.find((s) => max / s <= 4) ?? Math.ceil(max / 4);
  return { max: Math.ceil(max / step) * step, step };
}
