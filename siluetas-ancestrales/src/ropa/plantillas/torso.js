// Contorno de las prendas de torso: escotes, bajos y el perfil del cuerpo vestido (vestidos, túnicas, chaquetas).

import { lerp, limitar } from '../../nucleo/numeros.js';
import { perfilTorso } from '../../figura/cuerpo/cuerpo.js';

export function escotePts(M, tipo, prof = 1) {
  const { w, y, H } = M;
  const y0 = y.hombro - H * 0.016, xn = w.cuello * 1.08;
  switch (tipo) {
    case 'v': { const yE = y.hombro + H * (0.04 + 0.09 * prof); return [[0, yE, true], [xn * 0.5, lerp(yE, y0, 0.5)], [xn, y0]]; }
    case 'cuadrado': { const yE = y.hombro + H * (0.022 + 0.03 * prof); return [[0, yE, true], [xn * 0.92, yE, true], [xn * 0.96, y0, true]]; }
    case 'barco': { const xb = w.cuello + (w.hombro - w.cuello) * 0.7; return [[0, y.hombro + H * 0.012], [xb * 0.5, y.hombro + H * 0.006], [xb,
      y.hombro - H * 0.004]]; }
    case 'alto': { const yE = y.menton + (y.cuello - y.menton) * 0.35; return [[0, yE, true], [w.cuello * 1.03, yE, true], [w.cuello * 1.1, lerp(yE, y0, 0.6)],
      [xn, y0]]; }
    case 'ojal': { const yE = y.hombro + H * 0.04; return [[0, yE], [xn * 0.5, yE - H * 0.004], [xn * 0.95, lerp(yE, y0, 0.6)], [xn, y0]]; }
    default: { const yE = y.hombro + H * (0.012 + 0.03 * prof); return [[0, yE], [xn * 0.5, yE - H * 0.003], [xn * 0.9, lerp(yE, y0, 0.55)], [xn, y0]]; }
  }
}

export function puntosBajo(estilo, xH, yH, H) {
  const base = (a) => [xH, yH + (a ?? 0), true];
  switch (estilo) {
    case 'curvo': return [base(), [xH * 0.5, yH + H * 0.011], [0, yH + H * 0.015, true]];
    case 'ondulado': return [base(), [xH * 0.75, yH + H * 0.012], [xH * 0.5, yH - H * 0.004], [xH * 0.25, yH + H * 0.012], [0, yH + H * 0.002, true]];
    case 'dentado': return [base(), [xH * 0.8, yH + H * 0.022, true], [xH * 0.6, yH, true], [xH * 0.4, yH + H * 0.022, true], [xH * 0.2, yH, true], [0,
      yH + H * 0.018, true]];
    case 'pico': return [base(), [xH * 0.5, yH + H * 0.02], [0, yH + H * 0.055, true]];
    case 'curvo-alto': return [base(), [xH * 0.5, yH - H * 0.008], [0, yH - H * 0.02, true]];
    case 'flecos': return [base(), [0, yH + H * 0.004, true]];
    default: return [base(), [0, yH + H * 0.004, true]];
  }
}

/** Escotes que dejan los hombros al aire: el corpiño termina arriba del pecho y los tirantes van aparte. */
export const ESCOTES_SIN_HOMBRO = ['tirantes', 'corazon', 'asimetrico', 'halter'];

/** Cuánto se abre la falda hacia el bajo según la forma (t de 0 en la cadera a 1 en el bajo). */
export function vueloSegunForma(forma, t) {
  switch (forma) {
    case 'sirena': return t ** 4;
    case 'trapecio': return t ** 0.75;
    case 'globo': return Math.sin(Math.PI * t) * 0.85;
    case 'tubo': return 0;
    default: return t ** 1.15;
  }
}

/** Corta la lista de puntos en la altura `yHem`, interpolando el último tramo (y cerrando en el bajo si no llegó). */
function cortarEnBajo(pts, yHem) {
  const corte = [];
  for (let i = 0; i < pts.length; i++) {
    if (pts[i][1] < yHem) corte.push(pts[i]);
    else { const a = corte[corte.length - 1] ?? pts[0], b = pts[i]; const t = (yHem - a[1]) / ((b[1] - a[1]) || 1); corte.push([lerp(a[0], b[0], limitar(t, 0,
      1)), yHem]); break; }
  }
  if (corte[corte.length - 1][1] < yHem) corte.push([corte[corte.length - 1][0], yHem]);
  return corte;
}

/** Mitad derecha del contorno de una prenda de torso, del escote al bajo. Devuelve también el perfil sin el bajo. */
export function perfilVestido(M, o) {
  const { w, y, H } = M;
  const { d = 0, cin = 1, vuelo = 0, yHem, sinMangas = false, escote = 'redondo', prof = 1, bajo = 'recto', forma } = o;
  const T = perfilTorso(M, 0);
  const sinHombro = ESCOTES_SIN_HOMBRO.includes(escote);
  const yTop = y.pecho - H * 0.02 + (prof - 1) * H * 0.02, xTop = w.pecho * 0.95 + d;
  const E = sinHombro
    ? [[0, yTop + (escote === 'corazon' ? H * 0.022 : 0)], [xTop * 0.5, yTop - H * 0.006], [xTop, yTop + H * 0.004, true]]
    : escotePts(M, escote, prof);
  const pts = E.slice();
  const wd = (i, peso) => d * lerp(1, cin, peso);
  if (sinHombro) {
    pts.push([w.pecho * 0.97 + d, lerp(yTop, y.pecho, 0.7) + H * 0.004]);
  } else if (sinMangas) {
    const xs = lerp(w.cuello * 1.08, w.hombro, 0.5);
    pts.push([xs, y.hombro - H * 0.006], [xs + H * 0.003, y.hombro + H * 0.03], [w.pecho * 0.9 + d * 0.3, y.axila + H * 0.008]);
  } else if (escote !== 'barco') {
    pts.push([T[2][0] + d * 0.5, T[2][1]]);
    pts.push([T[3][0] + d, T[3][1]]);
    pts.push([T[4][0] + d, T[4][1]]);
  } else {
    pts.push([T[3][0] + d, T[3][1]], [T[4][0] + d, T[4][1]]);
  }
  pts.push([T[6][0] + d, T[6][1]]);
  pts.push([T[7][0] + wd(7, 0.5), T[7][1]]);
  pts.push([T[8][0] + wd(8, 1), T[8][1]]);
  pts.push([T[9][0] + wd(9, 0.5), T[9][1]]);
  pts.push([T[10][0] + d, T[10][1]]);
  if (yHem > y.cadera) {
    for (const t of [0.25, 0.55, 0.8, 1]) {
      pts.push([w.cadera + d + vuelo * H * vueloSegunForma(forma, t), lerp(y.cadera, yHem, t)]);
    }
  }
  const corte = cortarEnBajo(pts, yHem);
  const fin = corte[corte.length - 1];
  const sinBajo = corte.slice();
  const completo = corte.slice(0, -1).concat(puntosBajo(bajo, fin[0], fin[1], H));
  return { completo, perfil: sinBajo, xBajo: fin[0], yBajo: fin[1], escote: E };
}
