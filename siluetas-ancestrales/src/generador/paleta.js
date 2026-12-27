// Paletas y colores de las prendas.

import { esHex, hexAHsl, hexARgb, hslAHex, variar } from '../nucleo/color.js';
import { crearAzar } from '../nucleo/azar.js';
import { limitar } from '../nucleo/numeros.js';
import { TINTES, TINTES_POR_ID } from '../../datos/catalogo/colores/tintes.js';
import { disponible } from './consulta-catalogo.js';
import { textoDeAnio, mostrar } from '../nucleo/texto.js';
import { propio } from '../nucleo/tablas.js';
import { validarNombres, validarOpciones } from './validacion.js';

const distanciaColor = (a, b) => { const [r1, g1, b1] = hexARgb(a), [r2, g2, b2] = hexARgb(b); return (r1 - r2) ** 2 + (g1 - g2) ** 2 + (b1 - b2) ** 2; };

/**
 * Los tintes de `ids` que existían en el año dado. Si ninguno (un traje de 1900 con un tinte que dejó de usarse en 1870),
 * se buscan los más parecidos de la misma familia de color que sí existían, para no dibujar un tinte de otra época.
 * Devuelve { ok, sustituye }: `sustituye` es el tinte pedido al que reemplazan, o null.
 */
export function tintesDelAnio(ids, anio) {
  if (!Array.isArray(ids)) throw new Error('tintesDelAnio necesita una lista de ids de tinte.');
  const ok = ids.filter((id) => { const t = propio(TINTES_POR_ID, id); return t && disponible(t, anio); });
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
export function generarPaleta(opc = {}) {
  validarNombres(opc, ['esquema', 'semilla', 'base']);
  const { esquema = 'analogo', semilla = 1, base } = opc;
  validarOpciones({ esquema, semilla });
  if (base !== undefined && !esHex(base)) throw new Error(`Color base no válido: ${mostrar(base)}. Debe ser #rrggbb.`);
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
    if (t.sustituye) avisos.push(`El tinte «${t.sustituye.nombre}» no existía en el año ${textoDeAnio(anio)}: se usó «${t.nombre}», el más parecido de su época.`);
  }
  return { colores: p, nombres, ids, avisos };
}
