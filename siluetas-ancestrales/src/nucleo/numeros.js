// Números: límites, interpolación, ángulos, giros y redondeo.

export const limitar = (v, a, b) => Math.min(b, Math.max(a, v));
export const lerp = (a, b, t) => a + (b - a) * t;

/** Si `anio` cae en la época [desde, hasta]; sin año, cualquier época vale. */
export const enEpoca = ([desde, hasta], anio) => anio === undefined || anio === null || (anio >= desde && anio <= hasta);

/**
 * Valor de una tabla de puntos a la altura `v`, interpolando entre los dos vecinos; fuera de la tabla, el del extremo.
 * `de` y `a`: en qué posición del punto está lo que se busca y lo que se devuelve.
 */
export function interpolar(puntos, v, de = 0, a = 1) {
  if (v <= puntos[0][de]) return puntos[0][a];
  for (let i = 1; i < puntos.length; i++) {
    const p = puntos[i - 1], q = puntos[i];
    if (v <= q[de]) return lerp(p[a], q[a], (v - p[de]) / (q[de] - p[de]));
  }
  return puntos[puntos.length - 1][a];
}

/** Redondea a `d` decimales, sin dejar -0. */
export const redondear = (v, d = 1) => Math.round(v * 10 ** d) / 10 ** d + 0;

/** Grados a radianes. */
export const radianes = (grados) => (grados * Math.PI) / 180;

/** Gira el vector [x, y] `a` radianes. */
export const girarVector = ([x, y], a) => [x * Math.cos(a) - y * Math.sin(a), x * Math.sin(a) + y * Math.cos(a)];

/** El vector [x, y] con largo 1 (el nulo queda igual). */
export const unitario = ([x, y]) => { const l = Math.hypot(x, y) || 1; return [x / l, y / l]; };

/** Redondea a 2 decimales y falla si no es finito: un NaN en un trazo no debe llegar al SVG. */
export function num(v) {
  if (!Number.isFinite(v)) throw new Error(`Coordenada no finita en un trazo: ${v}`);
  return Math.round(v * 100) / 100;
}
