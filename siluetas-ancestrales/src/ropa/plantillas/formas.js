// Formas básicas que comparten las plantillas: relleno, partes y líneas del dibujo, sombras y pliegues.

import { oscurecer, aclarar } from '../../nucleo/color.js';
import { anchoEn } from './medidas.js';

export const relleno = (p, k, ctx) =>
  p.patron ? ctx.patron(p.patron.tipo ?? p.patron, k.principal, k[p.patron.rol ?? 'secundario'] ?? k.secundario, p.patron.escala ?? 1) : k.principal;

export const parte = (d, fill, k, extra = {}) => ({ d, fill, contorno: oscurecer(k.principal, 0.5), volumen: true, ...extra });
export const linea = (d, stroke, sw, op = 1, extra = {}) => ({ d, fill: 'none', stroke, sw, op, cap: 'round', ...extra });
export const sombraDe = (c) => oscurecer(c, 0.32);

/** Pliegues verticales entre dos alturas: una línea de sombra y, al lado, otra de luz, ambas suaves, para dar relieve sin dibujar bordes. */
export function pliegues(M, perfil, yA, yB, n, color, amp = 0.012) {
  const out = [];
  for (let i = 1; i <= n; i++) {
    const f = (i / (n + 1)) * 2 - 1;
    const xa = f * anchoEn(perfil, yA) * 0.92, xb = f * anchoEn(perfil, yB) * 0.96;
    const mx = (xa + xb) / 2 + (i % 2 ? 1 : -1) * M.H * amp;
    const fin = yB - (i % 2) * M.H * 0.006;
    const ruta = (dx) => `M${M.cx + xa + dx} ${yA}Q${M.cx + mx + dx} ${(yA + yB) / 2} ${M.cx + xb + dx} ${fin}`;
    out.push(linea(ruta(0), sombraDe(color), 2.2, 0.34, { suave: true }));
    out.push(linea(ruta(2.6), aclarar(color, 0.28), 1.6, 0.32, { suave: true }));
  }
  return out;
}
