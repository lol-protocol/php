// Trazos de SVG: curvas suaves, polígonos, contornos simétricos y tubos.
// Un punto es [x, y] o [x, y, true]; el tercer valor marca una esquina (sin suavizar).

import { limitar, num } from './numeros.js';

/** Curva suave cerrada o abierta por los puntos (Catmull-Rom pasada a Bézier). */
export function suavizar(pts, cerrado = true, tension = 1) {
  const n = pts.length;
  if (n < 2) return '';
  const P = (i) => (cerrado ? pts[((i % n) + n) % n] : pts[limitar(i, 0, n - 1)]);
  let d = `M${num(pts[0][0])} ${num(pts[0][1])}`;
  const tramos = cerrado ? n : n - 1;
  for (let i = 0; i < tramos; i++) {
    const p0 = P(i - 1), p1 = P(i), p2 = P(i + 1), p3 = P(i + 2);
    const c1 = p1[2] ? p1 : [p1[0] + ((p2[0] - p0[0]) / 6) * tension, p1[1] + ((p2[1] - p0[1]) / 6) * tension];
    const c2 = p2[2] ? p2 : [p2[0] - ((p3[0] - p1[0]) / 6) * tension, p2[1] - ((p3[1] - p1[1]) / 6) * tension];
    d += `C${num(c1[0])} ${num(c1[1])} ${num(c2[0])} ${num(c2[1])} ${num(p2[0])} ${num(p2[1])}`;
  }
  return d + (cerrado ? 'Z' : '');
}

/** Polilínea recta cerrada por los puntos. */
export function poligono(pts) {
  return `M${pts.map((p) => `${num(p[0])} ${num(p[1])}`).join('L')}Z`;
}

/**
 * Contorno simétrico: recibe la mitad derecha (x relativa al eje) de arriba abajo y devuelve
 * el contorno completo. El primer y el último punto deben estar sobre el eje (x = 0).
 */
export function espejo(mitad, cx) {
  const der = mitad.map((p) => [cx + p[0], p[1], p[2]]);
  const izq = [];
  for (let i = mitad.length - 2; i >= 1; i--) izq.push([cx - mitad[i][0], mitad[i][1], mitad[i][2]]);
  return der.concat(izq);
}

/**
 * Contorno de un tubo (brazo, pierna, manga) a partir de una línea central y el semiancho en cada punto.
 * `capa`: 'redonda' cierra el extremo final con un arco; 'plana' lo deja recto.
 */
export function tubo(linea, anchos, capa = 'redonda') {
  const n = linea.length;
  const dir = (i) => {
    const a = linea[Math.max(i - 1, 0)], b = linea[Math.min(i + 1, n - 1)];
    const dx = b[0] - a[0], dy = b[1] - a[1], l = Math.hypot(dx, dy) || 1;
    return [dx / l, dy / l];
  };
  const izq = [], der = [];
  for (let i = 0; i < n; i++) {
    const [dx, dy] = dir(i), w = anchos[i];
    izq.push([linea[i][0] - dy * w, linea[i][1] + dx * w]);
    der.push([linea[i][0] + dy * w, linea[i][1] - dx * w]);
  }
  const [ex, ey] = dir(n - 1), w = anchos[n - 1];
  const fin = capa === 'redonda'
    ? [[linea[n - 1][0] + ex * w * 0.9, linea[n - 1][1] + ey * w * 0.9]]
    : [];
  const esquinas = capa === 'plana';
  if (esquinas) { izq[n - 1][2] = true; der[n - 1][2] = true; }
  return [...izq, ...fin, ...der.reverse()];
}
