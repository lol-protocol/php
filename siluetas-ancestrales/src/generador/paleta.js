// Paletas y colores de las prendas.
import { aclarar, hexAHsl, hexARgb, hslAHex, luminancia, mezclar, oscurecer, variar } from '../nucleo/color.js';
import { crearAzar } from '../nucleo/azar.js';
import { limitar } from '../nucleo/numeros.js';
import { TINTES, TINTES_POR_ID } from '../../datos/catalogo/colores/tintes.js';
import { distribucionColor, muestrearColor, muestrearColorLibre } from '../../datos/catalogo/colores/distribucion.js';
import { disponible } from './consulta-catalogo.js';

const distanciaColor = (a, b) => { const [r1, g1, b1] = hexARgb(a), [r2, g2, b2] = hexARgb(b); return (r1 - r2) ** 2 + (g1 - g2) ** 2 + (b1 - b2) ** 2; };

/**
 * Los tintes de `ids` que existían en el año dado. Si ninguno (un traje de 1900 con un tinte que dejó de usarse en 1870),
 * se buscan los más parecidos de la misma familia de color que sí existían, para no dibujar un tinte de otra época.
 * Devuelve { ok, sustituye }: `sustituye` es el tinte pedido al que reemplazan, o null.
 */
export function tintesDelAnio(ids, anio) {
  const ok = ids.filter((id) => { const t = TINTES_POR_ID[id]; return t && disponible(t, anio); });
  if (ok.length || anio === undefined) return { ok: ok.length ? ok : ids, sustituye: null };
  const original = TINTES_POR_ID[ids[0]];
  if (!original) return { ok: ids, sustituye: null };
  const mismos = (soloFamilia) => TINTES.filter((t) => disponible(t, anio) && (!soloFamilia || t.familia === original.familia));
  const candidatos = mismos(true).length ? mismos(true) : mismos(false);
  const cerca = candidatos.sort((x, y) => distanciaColor(x.hex, original.hex) - distanciaColor(y.hex, original.hex)).slice(0, 3).map((t) => t.id);
  return cerca.length ? { ok: cerca, sustituye: original } : { ok: ids, sustituye: null };
}

/** Un tinte disponible en el año dado (si hay uno en la lista), con una pequeña variación. */
function tinteDe(ids, azar, anio) {
  const { ok, sustituye } = tintesDelAnio(ids, anio);
  const id = azar.elegir(ok);
  const t = TINTES_POR_ID[id];
  if (!t) throw new Error(`Tinte desconocido: ${id}`);
  return { id, nombre: t.nombre, hex: variar(t.hex, azar, { tono: 4, sat: 0.04, luz: 0.04 }), sustituye };
}

/**
 * Paleta de cuatro colores {A, B, C, D} (principal, secundario, ribete, detalle).
 * esquema: 'analogo' | 'complementario' | 'triada' | 'monocromo' | 'tierra' | 'festivo'.
 */
export function generarPaleta({ esquema = 'analogo', semilla = 1, base } = {}) {
  const azar = crearAzar(`paleta:${semilla}`);
  const h0 = base ? hexAHsl(base)[0] : azar.entre(0, 360);
  const s0 = azar.entre(0.35, 0.7), l0 = azar.entre(0.28, 0.5);
  const c = (h, s, l) => hslAHex(h, limitar(s, 0.05, 0.95), limitar(l, 0.08, 0.92));
  let A, B, C, D;
  switch (esquema) {
    case 'complementario': A = c(h0, s0, l0); B = c(h0 + 180, s0 * 0.9, l0 + 0.08); C = c(h0 + 180, s0, l0 - 0.1); D = c(h0 + 40, 0.7, 0.55); break;
    case 'triada': A = c(h0, s0, l0); B = c(h0 + 120, s0 * 0.85, l0 + 0.05); C = c(h0 + 240, s0 * 0.85, l0); D = c(h0 + 60, 0.75, 0.55); break;
    case 'monocromo': A = c(h0, s0, l0); B = c(h0, s0 * 0.8, l0 + 0.18); C = c(h0, s0, l0 - 0.14); D = c(h0, s0 * 0.6, l0 + 0.32); break;
    case 'tierra': { const h = azar.entre(18, 48); A = c(h, azar.entre(0.3, 0.55), azar.entre(0.28, 0.45)); B = c(h + 10, 0.3, 0.6); C = c(h - 8, 0.45, 0.22); D = c(h + 5, 0.6, 0.5); break; }
    case 'festivo': A = c(h0, 0.5, 0.36); B = c(h0 + 150, 0.45, 0.5); C = c(h0 + 210, 0.5, 0.38); D = c(h0 + 45, 0.62, 0.55); break;
    default: A = c(h0, s0, l0); B = c(h0 + 28, s0 * 0.9, l0 + 0.1); C = c(h0 - 28, s0, l0 - 0.1); D = c(h0 + 60, 0.7, 0.55);
  }
  return { A, B, C, D };
}

/** Paleta histórica: un tinte por letra, de las listas del atuendo, respetando la época. */
export function paletaDeAtuendo(a, azar, anio) {
  const p = {}, nombres = {}, ids = {}, avisos = [];
  for (const [letra, lista] of Object.entries(a.paleta)) {
    const t = tinteDe(lista, azar, anio);
    p[letra] = t.hex; nombres[letra] = t.nombre; ids[letra] = t.id;
    if (t.sustituye) avisos.push(`El tinte «${t.sustituye.nombre}» no existía en el año ${anio}: se usó «${t.nombre}», el más parecido de su época.`);
  }
  return { colores: p, nombres, ids, avisos };
}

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
  // Que el ribete y el detalle se distingan del color principal.
  if (Math.abs(luminancia(k.ribete) - luminancia(k.principal)) < 0.04 && k.ribete === k.principal) {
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

// ---------- Variación de parámetros ----------

export function variarParams(params, azar, fuerza) {
  const p = { ...params };
  if (typeof p.holgura === 'number') p.holgura = Math.max(0.002, p.holgura * azar.entre(1 - 0.25 * fuerza, 1 + 0.3 * fuerza));
  if (typeof p.vuelo === 'number') p.vuelo = Math.max(0, p.vuelo * azar.entre(1 - 0.25 * fuerza, 1 + 0.25 * fuerza));
  if (typeof p.pliegues === 'number') p.pliegues = Math.max(0, p.pliegues + azar.int(-1, 1) * Math.round(fuerza));
  if (typeof p.ancho === 'number' && p.ancho < 3) p.ancho = p.ancho * azar.entre(0.9, 1.1);
  return p;
}

// ---------- Rasgos de la persona ----------
