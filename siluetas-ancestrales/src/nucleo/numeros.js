// Números: límites, interpolación y redondeo seguro de coordenadas.

export const limitar = (v, a, b) => Math.min(b, Math.max(a, v));
export const lerp = (a, b, t) => a + (b - a) * t;

/** Redondea a 2 decimales y falla si no es finito: un NaN en un trazo no debe llegar al SVG. */
export function num(v) {
  if (!Number.isFinite(v)) throw new Error(`Coordenada no finita en un trazo: ${v}`);
  return Math.round(v * 100) / 100;
}
