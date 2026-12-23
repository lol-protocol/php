// Cabeza de frente, orejas, rostro opcional, peinados, barbas y tocados.
// Las formas se dibujan en unidades de la cabeza: x en semianchos (1 = sienes), y en alturas de cabeza desde la coronilla.

import { suavizar, espejo } from '../../nucleo/trazos.js';
import { oscurecer, aclarar, mezclar } from '../../nucleo/color.js';
import { limitar, lerp } from '../../nucleo/numeros.js';
import { S, raya } from './formas.js';
export { BARBAS, BARBAS_ID } from './barbas.js';
export { PEINADOS, PEINADOS_ID } from './peinados.js';
export { TOCADOS, TOCADOS_ID } from './tocados.js';

export function geometriaCabeza(M, rostro = {}) {
  const headH = M.y.menton - M.y.cabeza;
  const ancho = limitar(rostro.ancho ?? 1, 0.85, 1.2);
  const hw = headH * (M.u < 0.5 ? 0.40 : 0.365) * ancho;
  const top = M.y.cabeza;
  const cx = M.cx;
  const P = (xu, yu) => [cx + xu * hw, top + yu * headH];
  /** Contorno cerrado a partir de la mitad derecha en unidades; el primer y último punto van sobre el eje. */
  const E = (mitad) => suavizar(espejo(mitad.map((p) => [p[0] * hw, top + p[1] * headH, p[2]]), cx));
  const C = (xu, yu, rx, ry) => { // elipse (en unidades)
    const [x, y] = P(xu, yu), a = rx * hw, b = ry * headH;
    return suavizar([[x + a, y], [x, y + b], [x - a, y], [x, y - b]]);
  };
  return { M, P, E, C, hw, headH, top, cx, rostro };
}

const MANDIBULAS = {
  ovalada: [[0.74, 0.82], [0.44, 0.96]],
  cuadrada: [[0.84, 0.76], [0.66, 0.93], [0.4, 0.99]],
  redonda: [[0.84, 0.78], [0.58, 0.95]],
  afilada: [[0.64, 0.82], [0.34, 0.97]],
};

export const MANDIBULAS_ID = Object.keys(MANDIBULAS);

export function trazoCabeza(G) {
  const mand = MANDIBULAS[G.rostro?.mandibula] ?? MANDIBULAS.ovalada;
  return G.E([[0, 0], [0.55, 0.025], [0.9, 0.12], [1.0, 0.3], [0.97, 0.5], [0.92, 0.64], ...mand, [0, 1.0]]);
}

export function trazoOrejas(G) {
  const o = (s) => {
    const [x, y] = G.P(s * 1.0, 0.52);
    const a = G.hw * 0.17, b = G.headH * 0.115;
    return suavizar([[x + s * a * 1.3, y - b * 0.2], [x + s * a * 0.4, y + b], [x - s * a * 0.2, y + b * 0.4], [x - s * a * 0.2, y - b * 0.8], [x + s * a * 0.7, y - b]]);
  };
  return [o(1), o(-1)];
}

/** Rasgos suaves, solo si se piden: la silueta por defecto no los lleva. */
export function rasgosRostro(G, piel) {
  const osc = oscurecer(piel, 0.42), suave = oscurecer(piel, 0.18);
  const f = [];
  for (const s of [-1, 1]) {
    f.push(S(G.C(s * 0.42, 0.43, 0.15, 0.028), osc, { op: 0.8 }));
    f.push(raya(G, [[s * 0.62, 0.36], [s * 0.4, 0.34], [s * 0.2, 0.355]], { stroke: oscurecer(piel, 0.5), sw: 1.6, op: 0.55, cap: 'round' }));
  }
  f.push(raya(G, [[-0.06, 0.45], [-0.1, 0.62], [0, 0.67], [0.1, 0.62], [0.06, 0.45]], { stroke: suave, sw: 1.6, op: 0.7, cap: 'round' }));
  f.push(raya(G, [[-0.2, 0.79], [0, 0.815], [0.2, 0.79]], { stroke: oscurecer(piel, 0.45), sw: 1.8, op: 0.75, cap: 'round' }));
  return f;
}

// ---------- Cabello ----------

/**
 * Color de brillo de un cabello.
 * @deprecated Sin uso desde 2026-12: el volumen del pelo sale de los degradados de dibujo/pintor.js.
 */
export const brilloCabello = (c) => aclarar(c, 0.18);

/** @deprecated Sin uso desde aquí (revisado en 2026-12): se importan de nucleo/color.js y nucleo/numeros.js. */
export { mezclar, lerp };
