// Plantilla `poncho`: ponchos y mantas de una pieza sobre los hombros; lee `largo`, `ancho`, `punta`, `listas` y
// `flecos` (que siguen el borde y solo salen si se piden).
import { suavizar, espejo } from '../../nucleo/trazos.js';
import { lerp } from '../../nucleo/numeros.js';
import { yLargo, anchoEn } from './medidas.js';
import { relleno, parte, linea, sombraDe } from './formas.js';
import { flecos } from './adornos.js';

/**
 * Altura del borde de abajo a `dx` del centro. El bajo es una curva: de la esquina `a` a la punta `c`, pasando por `b`, con
 * los mismos puntos de control que le da `suavizar`.
 */
function alturaDelBajo([a, b, c]) {
  const vx = (c[0] - a[0]) / 6, vy = (c[1] - a[1]) / 6;
  const tramos = [[c, c, [b[0] + vx, b[1] + vy], b], [b, [b[0] - vx, b[1] - vy], a, a]]; // de la punta hacia afuera
  const borde = tramos.flatMap((q) => Array.from({ length: 9 }, (_, i) => {
    const t = i / 8, s = 1 - t, en = (e) => s ** 3 * q[0][e] + 3 * s * s * t * q[1][e] + 3 * s * t * t * q[2][e] + t ** 3 * q[3][e];
    return [en(1), en(0)];
  }));
  return (dx) => anchoEn(borde, dx); // la misma interpolación que el ancho, con los ejes cambiados
}

export function poncho(M, p, k, ctx) {
  const { H, y, cx, w } = M;
  const F = relleno(p, k, ctx);
  const yH = yLargo(M, p.largo ?? 'cadera');
  const a = (p.ancho ?? 1) * H;
  const xs = w.hombro + 0.06 * a;
  const xe = w.hombro + 0.09 * a;
  const half = [
    [0, y.hombro + H * 0.045, true], [w.cuello * 0.9, y.hombro + H * 0.012], [w.cuello * 1.3, y.hombro - H * 0.014],
    [xs * 0.7, y.hombro + H * 0.005], [xs, lerp(y.hombro, y.codo, 0.45)], [xe, lerp(y.codo, yH, 0.35)],
    [xe * 0.97, yH, true], [xe * 0.5, yH + H * 0.012], [0, yH + H * (p.punta ?? 0.06), true],
  ];
  const partes = [parte(suavizar(espejo(half, cx)), F, k)];
  const detalles = [];
  const prof = half.slice(3);
  if (p.listas) {
    for (let i = 1; i <= p.listas; i++) {
      const yy = lerp(y.hombro + H * 0.08, yH, i / (p.listas + 1));
      const xx = anchoEn(prof, yy);
      detalles.push(linea(`M${cx - xx} ${yy}L${cx + xx} ${yy + H * 0.012}`, i % 2 ? k.secundario : k.ribete, Math.max(3, H * 0.007), 1, { cap: 'butt' }));
    }
  }
  detalles.push(linea(`M${cx - w.cuello * 1.3} ${y.hombro - H * 0.014}Q${cx} ${y.hombro + H * 0.052} ${cx + w.cuello * 1.3} ${y.hombro - H * 0.014}`, k.ribete ?? sombraDe(k.principal), Math.max(3, H * 0.008), 1, { cap: 'butt' }));
  if (p.flecos) detalles.push(...flecos(M, yH, xe * 0.97, k.ribete ?? k.detalle, alturaDelBajo(half.slice(-3))));
  return { atras: [], partes, detalles };
}
