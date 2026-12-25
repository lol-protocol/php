// Colores de cada prenda de una persona: los de su perfil o los de la paleta del atuendo, los conjuntos que van
// del mismo color, la distinción entre capas y la variación de los parámetros.

import { aclarar, luminancia, mezclar, oscurecer, variar } from '../nucleo/color.js';
import { TINTES_POR_ID } from '../../datos/catalogo/colores/tintes.js';
import { distribucionColor, muestrearColor, muestrearColorLibre } from '../../datos/catalogo/colores/distribucion.js';
import { copiar } from '../nucleo/tablas.js';

/**
 * Colores de una prenda. Si tiene perfil propio para un rol se elige según su %, con los tintes que el atuendo ya usa
 * pesando 2,5 veces más; si no, se usa el color de la letra de la paleta del atuendo.
 * ctx: { azar, anio, usarPerfiles, idsPaleta, preferidos }. Devuelve { k, info } con info[rol] = { id, nombre, pct, origen }.
 */
export function coloresDePrenda(pr, pal, ctx) {
  const A = pal.A ?? '#c9b99a';
  const B = pal.B ?? mezclar(A, '#ffffff', 0.3);
  const C = pal.C ?? oscurecer(A, 0.28);
  const D = pal.D ?? '#caa24a';
  const letra = { A, B, C, D };
  const k = {}, info = {};
  for (const [rol, l] of Object.entries(pr.col)) {
    const elegido = ctx.libre ? muestrearColorLibre(pr.id, rol, ctx.azar, { anio: ctx.anio, preferidos: ctx.preferidos })
      : ctx.usarPerfiles ? muestrearColor(pr.id, rol, ctx.azar, { anio: ctx.anio, preferidos: ctx.preferidos }) : null;
    if (elegido) {
      k[rol] = variar(elegido.hex, ctx.azar, { tono: 3, sat: 0.04, luz: 0.04 });
      info[rol] = { id: elegido.id, nombre: elegido.nombre, pct: elegido.pct, origen: ctx.libre ? (elegido.origen === 'atuendo' ? 'catálogo (reparto de atuendos)' : 'perfil') : 'perfil' };
    } else {
      k[rol] = letra[l] ?? A;
      const id = ctx.idsPaleta?.[l];
      if (id) {
        const d = distribucionColor(pr.id, rol, { anio: ctx.anio });
        info[rol] = { id, nombre: TINTES_POR_ID[id]?.nombre ?? id, pct: d.find((x) => x.id === id)?.pct ?? null, origen: 'atuendo' };
      }
    }
  }
  // Que el ribete se distinga del color principal.
  if (k.ribete === k.principal) {
    k.ribete = luminancia(k.principal) > 0.35 ? oscurecer(k.principal, 0.35) : aclarar(k.principal, 0.35);
  }
  return { k, info };
}

/** Prendas que van juntas y suelen ser del mismo color: [prenda que manda, prenda que copia, probabilidad]. */
const CONJUNTOS = [
  ['pantalon-overol', 'overol-peto', 1],
  ['saco-terno', 'pantalon-vestir', 0.7],
  ['saco-terno', 'chaleco-terno', 0.8],
  ['saco-cruzado', 'pantalon-vestir', 0.7],
  ['traje-sastre', 'falda-lapiz', 0.75],
  ['saco-terno', 'pantalon-militar', 0.7],
];

export function enlazarConjuntos(prendas, azar) {
  for (const [a, b, prob] of CONJUNTOS) {
    const pa = prendas.find((p) => p.id === a), pb = prendas.find((p) => p.id === b);
    if (!pa || !pb || !pa.colorInfo?.principal || azar.n() >= prob) continue;
    pb.colores = { ...pb.colores, principal: pa.colores.principal };
    pb.colorInfo = { ...pb.colorInfo, principal: { ...pa.colorInfo.principal, origen: `igual que ${pa.nombre}` } };
  }
}

/** Una sobreprenda o un manto con el mismo color que la túnica de debajo se pierde: se pasa al color secundario o se oscurece. */
export function distinguirCapas(prendas, pal) {
  const torso = prendas.find((p) => p.ranura === 'torso');
  if (!torso) return;
  for (const p of prendas) {
    if (!['sobre', 'capa'].includes(p.ranura) || p.colores.principal !== torso.colores.principal || p.plantilla === 'delantal') continue;
    const alt = pal.B && Math.abs(luminancia(pal.B) - luminancia(pal.A)) > 0.05 ? pal.B : (luminancia(pal.A) > 0.4 ? oscurecer(pal.A, 0.32) : aclarar(pal.A, 0.3));
    p.colores = { ...p.colores, principal: alt, secundario: pal.A };
  }
}

export function variarParams(params, azar, fuerza) {
  const p = copiar(params ?? {}); // copia profunda: cambiar la prenda de una persona no toca el catálogo
  if (typeof p.holgura === 'number') p.holgura = Math.max(0.002, p.holgura * azar.entre(1 - 0.25 * fuerza, 1 + 0.3 * fuerza));
  if (typeof p.vuelo === 'number') p.vuelo = Math.max(0, p.vuelo * azar.entre(1 - 0.25 * fuerza, 1 + 0.25 * fuerza));
  if (typeof p.pliegues === 'number') p.pliegues = Math.max(0, p.pliegues + azar.int(-1, 1) * Math.round(fuerza));
  if (typeof p.ancho === 'number' && p.ancho < 3) p.ancho = p.ancho * azar.entre(0.9, 1.1);
  return p;
}
