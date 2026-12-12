// Mangas: dónde terminan, cómo se ensanchan según el tipo y las piezas que se dibujan.

import { suavizar, tubo } from '../../nucleo/trazos.js';
import { lerp } from '../../nucleo/numeros.js';
import { brazoEnU } from '../../figura/cuerpo/cuerpo.js';
import { parte, linea } from './formas.js';

export const brazoEnY = brazoEnU;

export function finManga(M, tipo) {
  const { y, H } = M;
  const y0 = y.hombro + H * 0.02;
  switch (tipo) {
    case 'corta': return lerp(y0, y.codo, 0.55);
    case 'tres-cuartos': return lerp(y.codo, y.muneca, 0.5);
    case 'codo': return y.codo + H * 0.012;
    case 'cap': return lerp(y0, y.codo, 0.28);
    case 'larga-mano': return y.muneca + H * 0.035;
    case 'kimono': return y.muneca + H * 0.045;
    default: return y.muneca - H * 0.006;
  }
}

export function mangaForma(M, s, tipo, d, vuelo = 0) {
  const { H, y } = M;
  const yA = y.hombro + H * 0.012, yB = finManga(M, tipo);
  const n = 6, linea = [], anchos = [];
  for (let i = 0; i < n; i++) {
    const t = i / (n - 1);
    const q = brazoEnY(M, s, lerp(yA, yB, t));
    let f = 1, desp = 0;
    if (tipo === 'campana') f = 1 + (1.2 + vuelo * 10) * t ** 1.6;
    else if (tipo === 'ancha') f = 1 + 0.7 * t;
    else if (tipo === 'globo') f = 1.5 - 0.5 * Math.min(1, t * 2.2) + (t > 0.8 ? 0.1 : 0);
    else if (tipo === 'kimono') { f = 1.55 + 0.85 * t; desp = H * 0.026 * t; }
    else if (tipo === 'abullonada') f = 1.55 - 0.55 * Math.min(1, t * 1.6);
    else if (tipo === 'farol') f = 1.5 - 0.5 * Math.min(1, t / 0.3) + 0.42 * Math.max(0, (t - 0.7) / 0.3) ** 1.3; // abullonada arriba y en el puño
    else if (tipo === 'pagoda') f = 1 + 1.5 * Math.max(0, (t - 0.4) / 0.6) ** 1.4;
    else if (tipo === 'ajustada') f = 0.9;
    else if (tipo === 'cap') f = 1.1;
    // Con el brazo levantado la manga ancha se recoge hacia el codo: menos vuelo.
    if (M.saludoLados.includes(s)) f = 1 + (f - 1) * 0.55;
    linea.push([q.x + (M.saludoLados.includes(s) ? 0 : s * desp), q.y]);
    anchos.push((q.w + d * (i === 0 ? 1.15 : 1)) * f);
  }
  return { pts: tubo(linea, anchos, 'plana'), linea, anchos, fin: { x: linea[n - 1][0], y: linea[n - 1][1], w: anchos[n - 1] } };
}

export function mangas(M, tipo, d, k, F, vuelo, puño) {
  const partes = [], detalles = [], fins = [];
  if (!tipo || tipo === 'sin') return { partes, detalles, fins };
  for (const s of [1, -1]) {
    const m = mangaForma(M, s, tipo, d, vuelo);
    partes.push(parte(suavizar(m.pts), F, k, { proyecta: true }));
    fins.push({ s, ...m.fin });
    if (puño) {
      const { x, y, w } = m.fin;
      detalles.push(linea(`M${x - w * 0.97} ${y - 1.5}L${x + w * 0.97} ${y - 1.5}`, k.ribete, Math.max(3, M.H * 0.011), 1, { cap: 'butt' }));
    }
  }
  return { partes, detalles, fins };
}
