// Transformaciones de rutas SVG de comandos absolutos (M, L, C, Z).

import { girarVector, num, radianes } from './numeros.js';

/** Aplica una deformación (x, y) → [x', y'] a todos los puntos de una ruta. */
export function deformarRuta(d, f) {
  return d.replace(/(-?\d+(?:\.\d+)?(?:e[-+]?\d+)?) (-?\d+(?:\.\d+)?(?:e[-+]?\d+)?)/g, (_, a, b) => { const [x, y] = f(Number(a), Number(b)); return `${num(x)} ${num(y)}`; });
}

/** Gira una ruta `ang` grados alrededor de (cx, cy). */
export function rotarRuta(d, ang, cx, cy) {
  const r = radianes(ang);
  return deformarRuta(d, (a, b) => { const [x, y] = girarVector([a - cx, b - cy], r); return [cx + x, cy + y]; });
}
