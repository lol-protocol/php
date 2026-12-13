// Adornos comunes de las prendas de torso: pieles, capucha, bolsillos, cinturón, cordones, tirantes y flecos.

import { suavizar, espejo, poligono, tubo } from '../../nucleo/trazos.js';
import { lerp } from '../../nucleo/numeros.js';
import { oscurecer, aclarar } from '../../nucleo/color.js';
import { anchoEn } from './medidas.js';
import { parte, linea, sombraDe } from './formas.js';

/** Franja de piel (puntitos mullidos) a lo largo de una ruta. */
export const pielRuta = (d, color, ancho = 7) => linea(d, color, ancho, 0.95, { dash: '0.1 5.2', cap: 'round' });

function adornoCapucha({ M, p, k, sombra }, atras, detalles) {
  const { H, y, cx, w } = M;
  if (p.capucha) {
    const mitad = [[0, y.menton - H * 0.004, true], [w.cuello * 1.6, y.menton + H * 0.012], [w.cuello * 2.5, y.cuello + H * 0.012], [w.hombro * 0.8,
      y.hombro + H * 0.012], [w.cuello * 1.8, y.hombro + H * 0.036], [0, y.hombro + H * 0.038, true]];
    atras.push({ d: suavizar(espejo(mitad, cx)), fill: aclarar(k.principal, 0.04), contorno: sombra, proyecta: true });
    for (const sg of [-1, 1]) detalles.push(linea(`M${cx + sg * w.cuello * 0.8} ${y.hombro + H * 0.02}Q${cx + sg * w.cuello * 0.9} ${y.pecho} ${cx + sg * w.cuello * 0.7} ${y.pecho + H * 0.05}`, k.ribete ?? k.detalle, 1.8, 0.9));
  }
}

function adornoCuelloCamisa({ M, p, k }, partes) {
  const { H, y, cx, w } = M;
  if (p.cuelloCamisa) {
    for (const sg of [-1, 1]) {
      partes.push({ d: poligono([[cx + sg * w.cuello * 0.15, y.hombro - H * 0.017], [cx + sg * w.cuello * 1.5, y.hombro - H * 0.012],
        [cx + sg * w.cuello * 1.25, y.hombro + H * 0.03]]), fill: aclarar(k.principal, 0.06), proyecta: true });
    }
  }
}

function adornoBolsillos({ M, p, per, prof, sombra, luz }, detalles) {
  const { H, y, cx, w } = M;
  const bol = p.bolsillos;
  if (bol === 'pecho' || bol === 'ambos') {
    for (const sg of [-1, 1]) {
      const x0 = cx + sg * w.pecho * 0.55 - H * 0.019, y0 = y.pecho + H * 0.018;
      detalles.push(linea(`M${x0} ${y0}L${x0 + H * 0.038} ${y0}L${x0 + H * 0.036} ${y0 + H * 0.034}L${x0 + H * 0.002} ${y0 + H * 0.034}Z`, sombra, 1.3, 0.5, { suave: true }));
      detalles.push(linea(`M${x0 + 1} ${y0 + 1.5}L${x0 + H * 0.037} ${y0 + 1.5}`, luz, 1.2, 0.5, { suave: true }));
    }
  }
  if (bol === 'cadera' || bol === 'ambos') {
    for (const sg of [-1, 1]) {
      const xa = cx + sg * anchoEn(prof, y.cadera - H * 0.03) * 0.78, ya = y.cintura + H * 0.045;
      detalles.push(linea(`M${xa} ${ya}L${xa - sg * H * 0.035} ${ya + H * 0.04}`, sombra, 1.6, 0.55, { suave: true }));
      detalles.push(linea(`M${xa + sg * 2} ${ya + 1}L${xa - sg * H * 0.033} ${ya + H * 0.041}`, luz, 1.2, 0.5, { suave: true }));
    }
  }
  if (bol === 'canguro') {
    const ya = y.cintura + H * 0.01, yb = Math.min(per.yBajo - H * 0.02, y.cadera + H * 0.035), xa = anchoEn(prof, ya) * 0.62;
    detalles.push(linea(`M${cx - xa} ${ya}L${cx + xa} ${ya}L${cx + xa * 0.8} ${yb}L${cx - xa * 0.8} ${yb}Z`, sombra, 1.6, 0.5, { suave: true }));
    detalles.push(linea(`M${cx - xa + 2} ${ya + 2}L${cx + xa - 2} ${ya + 2}`, luz, 1.3, 0.5, { suave: true }));
  }
}

function adornoPieles({ M, p, per, fins, piel }, detalles) {
  const { cx } = M;
  if (p.pieles) {
    const todo = p.pieles === 'todo';
    if (todo || p.pieles === 'cuello') {
      const E = per.escote;
      const ruta = suavizar([...E.slice().reverse().map(([x, yy, c]) => [cx - x, yy, c]).slice(0, -1), ...E.map(([x, yy, c]) => [cx + x, yy, c])], false);
      detalles.push(pielRuta(ruta, piel, 9));
    }
    if (todo || p.pieles === 'puños') for (const f of fins) detalles.push(pielRuta(`M${f.x - f.w} ${f.y - 2}L${f.x + f.w} ${f.y - 2}`, piel, 8));
    if (todo || p.pieles === 'bajo') detalles.push(pielRuta(`M${cx - per.xBajo} ${per.yBajo - 3}L${cx + per.xBajo} ${per.yBajo - 3}`, piel, 8));
  }
}

function adornoCinturon({ M, p, k, prof, sombra, rect }, partes, detalles) {
  const { H, y, cx } = M;
  if (p.cinturon) {
    const yc = y.cintura, xa = anchoEn(prof, yc) + 1;
    partes.push({ d: rect(cx - xa, yc - H * 0.008, cx + xa, yc + H * 0.008), fill: k.secundario ?? sombra, plano: false, volumen: false, op: 0.95 });
    detalles.push({ d: suavizar([[cx - 5, yc - 5], [cx + 5, yc - 5], [cx + 5, yc + 5], [cx - 5, yc + 5]], true, 0.2), fill: k.detalle,
      stroke: oscurecer(k.detalle, 0.4), sw: 0.8 });
  }
}

function adornoCordones({ M, p, k }, detalles) {
  const { H, y, cx } = M;
  if (p.cordones) {
    const y0 = y.pecho - H * 0.005, y1 = y.cadera - H * 0.01, n = 7;
    let ruta = '';
    for (let i = 0; i < n; i++) { const yy = lerp(y0, y1, i / (n - 1)); ruta += `${i ? 'L' : 'M'}${cx + (i % 2 ? 7 : -7)} ${yy}`; }
    detalles.push(linea(ruta, k.detalle, 1.4, 0.95, { cap: 'round' }));
    for (let i = 0; i < n; i++) { const yy = lerp(y0, y1, i / (n - 1)); detalles.push({ d: suavizar([[cx - 8, yy], [cx - 6, yy + 1.5], [cx - 4, yy], [cx - 6,
      yy - 1.5]], true, 0.4), fill: k.detalle }); detalles.push({ d: suavizar([[cx + 8, yy], [cx + 6, yy + 1.5], [cx + 4, yy], [cx + 6, yy - 1.5]], true, 0.4), fill: k.detalle }); }
  }
}

/**
 * Capucha, bolsillos, cuello de camisa, ribetes de piel, cinturón y cordones: lo comparten túnicas, vestidos y chaquetas.
 * `per`: perfil de la prenda; `fins`: extremos de las mangas (para los puños de piel).
 */
export function adornosTorso(M, p, k, per, fins = []) {
  const atras = [], detalles = [], partes = [];
  const sombra = sombraDe(k.principal);
  const c = { M, p, k, per, fins, prof: per.perfil, sombra, luz: aclarar(k.principal, 0.3), piel: k.ribete ?? aclarar(k.principal, 0.35),
    rect: (x0, y0, x1, y1, ahusa = 0) => poligono([[x0, y0], [x1, y0], [x1 - ahusa, y1], [x0 + ahusa, y1]]) };
  adornoCapucha(c, atras, detalles);
  adornoCuelloCamisa(c, partes);
  adornoBolsillos(c, detalles);
  adornoPieles(c, detalles);
  adornoCinturon(c, partes, detalles);
  adornoCordones(c, detalles);
  return { atras, partes, detalles };
}

/** Tirantes de los escotes sin hombro. */
export function tirantesDe(M, escote, p, F, k, ladoUno = 1) {
  const { H, y, cx, w } = M;
  const yTop = y.pecho - H * 0.02 + ((p.prof ?? 1) - 1) * H * 0.02, xTop = w.pecho * 0.95 + (p.holgura ?? 0.004) * H;
  const tubo2 = (a, b, anchoPx) => parte(suavizar(tubo([a, b], [anchoPx, anchoPx], 'plana')), F, k, { volumen: false, proyecta: false });
  const out = [];
  const an = Math.max(2.5, H * 0.0075);
  if (escote === 'tirantes' || escote === 'corazon') for (const sg of [-1, 1]) out.push(tubo2([cx + sg * xTop * 0.62, yTop + 2], [cx + sg * w.cuello * 1.55,
    y.hombro - H * 0.008], an));
  if (escote === 'asimetrico') out.push(tubo2([cx + ladoUno * xTop * 0.9, yTop + 2], [cx + ladoUno * w.hombro * 0.85, y.hombro + H * 0.004], an * 2.2));
  if (escote === 'halter') for (const sg of [-1, 1]) out.push(tubo2([cx + sg * xTop * 0.72, yTop + 2], [cx + sg * w.cuello * 0.9, y.cuello + H * 0.005], an));
  return out;
}

export function flecos(M, yH, xH, color) {
  const out = [];
  const n = Math.max(6, Math.round((xH * 2) / 7));
  for (let i = 0; i < n; i++) {
    const x = M.cx - xH + (i / (n - 1)) * xH * 2;
    out.push(linea(`M${x} ${yH - 1}L${x + (i % 2 ? 1.5 : -1.5)} ${yH + M.H * 0.022}`, color, 1.6, 0.95));
  }
  return out;
}
