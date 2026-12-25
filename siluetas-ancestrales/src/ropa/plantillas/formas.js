// Formas básicas que comparten las plantillas: relleno, partes y líneas del dibujo, sombras y pliegues.

import { aclarar, oscurecer } from '../../nucleo/color.js';
import { lerp } from '../../nucleo/numeros.js';
import { poligono, suavizar } from '../../nucleo/trazos.js';
import { anchoEn } from './medidas.js';

export const relleno = (p, k, ctx) =>
  p.patron ? ctx.patron(p.patron.tipo ?? p.patron, k.principal, k[p.patron.rol ?? 'secundario'] ?? k.secundario, p.patron.escala ?? 1) : k.principal;

export const parte = (d, fill, k, extra = {}) => ({ d, fill, contorno: oscurecer(k.principal, 0.5), volumen: true, ...extra });
export const linea = (d, stroke, sw, op = 1, extra = {}) => ({ d, fill: 'none', stroke, sw, op, cap: 'round', ...extra });
export const sombraDe = (c) => oscurecer(c, 0.32);

/** Ribete: línea opaca con las puntas rectas. */
export const cinta = (d, stroke, sw, extra = {}) => linea(d, stroke, sw, 1, { cap: 'butt', ...extra });
/** Línea que da relieve (la sombra o la luz de un pliegue o de una costura), sin borde marcado. */
export const relieve = (d, stroke, sw, op) => linea(d, stroke, sw, op, { suave: true });
/** Pieza pequeña (hebilla, broche, colgante) con el borde de su color, `osc` más oscuro. */
export const pieza = (d, color, sw, osc = 0.4) => ({ d, fill: color, stroke: oscurecer(color, osc), sw });

/** Ruta recta centrada en `cx`, de semiancho `a`, a la altura `yy`; el lado derecho baja `caida`. */
export const recta = (cx, a, yy, caida = 0) => `M${cx - a} ${yy}L${cx + a} ${yy + caida}`;
/** Como `recta`, combada hacia el punto de control, a la altura `yc`. */
export const arco = (cx, a, yy, yc) => `M${cx - a} ${yy}Q${cx} ${yc} ${cx + a} ${yy}`;

/** Esquinas de una franja centrada en `cx`: de semiancho `xa` a la altura `ya` a semiancho `xb` a la altura `yb`. */
export const esquinas = (cx, xa, ya, xb, yb) => [[cx - xa, ya], [cx + xa, ya], [cx + xb, yb], [cx - xb, yb]];
export const franja = (...medidas) => poligono(esquinas(...medidas));

/** Rombo redondeado, de semiancho `rx` y semialto `ry`. */
export const rombo = (cx, yy, rx, ry = rx) => suavizar([[cx - rx, yy], [cx, yy + ry], [cx + rx, yy], [cx, yy - ry]]);
export const boton = (cx, yy, r, color) => pieza(rombo(cx, yy, r), color, 0.8);

/** Línea central del borde del escote, de un hombro al otro. `escote`: la mitad derecha, desde el centro. */
export const bordeDeEscote = (escote, cx) => suavizar([...escote.slice(1).reverse().map(([x, yy, c]) => [cx - x, yy, c]), ...escote.map(([x, yy, c]) => [cx + x, yy, c])], false);

/** Banda del bajo de una túnica o falda, lisa o con el patrón de `bandaPatron`. `alto`: el de `ribeteBajo: true` (fracción de la altura). */
export function bandaDelBajo(M, p, k, ctx, { perfil, xBajo, yBajo, alto }) {
  if (!p.ribeteBajo) return [];
  const y0 = yBajo - M.H * (p.ribeteBajo === true ? alto : p.ribeteBajo);
  const fill = p.bandaPatron ? ctx.patron(p.bandaPatron, k.ribete, k.detalle, 0.8) : k.ribete;
  return [{ d: franja(M.cx, anchoEn(perfil, y0), y0, xBajo, yBajo), fill }];
}

/** Volantes de una túnica o falda, repartidos entre la cadera y el bajo. `caida`: cuánto se curva cada uno (fracción de la altura). */
export function volantes(M, p, k, { perfil, yBajo, caida }) {
  const { H, y, cx } = M, n = p.volantes ?? 0;
  return Array.from({ length: n }, (_, i) => {
    const yy = lerp(y.cadera, yBajo, (i + 1) / (n + 1)), xx = anchoEn(perfil, yy);
    return linea(arco(cx, xx, yy, yy + H * caida), k.ribete ?? sombraDe(k.principal), Math.max(2, H * 0.006), 0.95);
  });
}

/** Pliegues verticales entre dos alturas: una línea de sombra y, al lado, otra de luz, ambas suaves, para dar relieve sin dibujar bordes. */
export function pliegues(M, perfil, yA, yB, n, color, amp = 0.012) {
  const out = [];
  for (let i = 1; i <= n; i++) {
    const f = (i / (n + 1)) * 2 - 1;
    const xa = f * anchoEn(perfil, yA) * 0.92, xb = f * anchoEn(perfil, yB) * 0.96;
    const mx = (xa + xb) / 2 + (i % 2 ? 1 : -1) * M.H * amp;
    const fin = yB - (i % 2) * M.H * 0.006;
    const ruta = (dx) => `M${M.cx + xa + dx} ${yA}Q${M.cx + mx + dx} ${(yA + yB) / 2} ${M.cx + xb + dx} ${fin}`;
    out.push(relieve(ruta(0), sombraDe(color), 2.2, 0.34));
    out.push(relieve(ruta(2.6), aclarar(color, 0.28), 1.6, 0.32));
  }
  return out;
}
