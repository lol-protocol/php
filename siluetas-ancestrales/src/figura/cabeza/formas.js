// Formas básicas que comparten los peinados, las barbas y los tocados.

import { suavizar } from '../../nucleo/trazos.js';

/** Una forma: su ruta, su relleno y lo demás (`stroke`, `op`…). */
export const S = (d, fill, extra = {}) => ({ d, fill, ...extra });

/** Línea suave y abierta por los puntos, en unidades de la cabeza; `trazo` lleva `stroke`, `sw`, `op`… */
export const raya = (G, puntos, trazo) => S(suavizar(puntos.map(([x, y]) => G.P(x, y)), false), 'none', trazo);

/** Un peinado o tocado que no tiene nada detrás de la cabeza. */
export const soloFrente = (formas) => (G, color) => ({ atras: [], frente: formas(G, color) });

/** Casquete que cubre el cráneo; `lat` es hasta dónde baja por los lados y `frente` dónde queda la línea del pelo. */
export function casquete(G, { vol = 0.06, frente = 0.17, lat = 0.34, ancho = 0 } = {}) {
  return G.E([
    [0, -vol * 1.3], [0.55 + ancho * 0.4, -vol * 1.0], [0.95 + ancho * 0.8, 0.07 - vol * 0.4],
    [1.03 + vol + ancho, 0.27], [1.0 + vol * 0.6 + ancho, lat],
    [0.88 + ancho * 0.3, lat - 0.08], [0.8, 0.2], [0.5, frente - 0.01], [0.25, frente + 0.015], [0, frente + 0.02],
  ]);
}
