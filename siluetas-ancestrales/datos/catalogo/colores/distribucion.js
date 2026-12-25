// Catálogo de colores por prenda, con la probabilidad de cada color.
//
// Hay dos orígenes:
//  1. PERFIL: la prenda tiene sus propios colores y pesos (los jeans solo en azules y grises; la camisa blanca casi
//     siempre blanca; el calzado en cueros y negros). Los pesos son relativos: se normalizan a 100 %.
//  2. ATUENDO: la prenda no tiene perfil propio y toma el color de la paleta del atuendo donde aparece (el chamal
//     mapuche, el kimono…). Su probabilidad se calcula con lo que el generador hace de verdad: el reparto
//     entre los atuendos que la llevan y, dentro de cada uno, entre los tintes de su letra de la paleta.
// En los dos casos se descartan los tintes que no existían en el año pedido (el denim es posterior a 1873).
//
// Los pesos son una estimación razonada, no una estadística medida: sirven para que la ropa se vea verosímil y
// para que se pueda ver y cambiar con qué frecuencia sale cada color.

import { TINTES_POR_ID } from './tintes.js';
import { ATUENDOS } from '../atuendos/index.js';
import { PRENDAS_POR_ID } from '../prendas/index.js';
import { perfilDe } from './perfiles.js';
import { enEpoca } from '../../../src/nucleo/numeros.js';
import { propio as deTabla } from '../../../src/nucleo/tablas.js';

function prendaPorId(id) {
  const prenda = deTabla(PRENDAS_POR_ID, id);
  if (!prenda) throw new Error(`Prenda desconocida: ${id}`);
  return prenda;
}

const disponible = (tinteId, anio) => {
  const t = TINTES_POR_ID[tinteId];
  return !!t && enEpoca([t.desde, t.hasta], anio);
};

function normalizar(pares, anio) {
  let lista = pares.filter(([id]) => disponible(id, anio));
  if (!lista.length) lista = pares.filter(([id]) => TINTES_POR_ID[id]);
  const total = lista.reduce((s, [, w]) => s + w, 0) || 1;
  return lista.map(([id, w]) => ({ id, nombre: TINTES_POR_ID[id].nombre, hex: TINTES_POR_ID[id].hex, pct: Math.round((w / total) * 1000) / 10 }))
    .sort((a, b) => b.pct - a.pct);
}

const cache = new Map();

/** Un color de la lista según su %; los `preferidos` pesan `refuerzo` veces más. */
const sortear = (lista, azar, preferidos, refuerzo) => azar.ponderado(lista.map((x) => [x, x.pct * (preferidos.includes(x.id) ? refuerzo : 1)]));

/**
 * Probabilidad de cada color de una prenda para un rol ('principal', 'secundario', 'ribete', 'detalle').
 * Devuelve [{ id, nombre, hex, pct }] de mayor a menor, sumando 100. Con `anio` descarta los tintes que aún no existían;
 * con `atuendo` (id) limita el cálculo derivado a ese atuendo.
 */
export function distribucionColor(prendaId, rol = 'principal', { anio, atuendo } = {}) {
  const clave = `${prendaId}|${rol}|${anio ?? ''}|${atuendo ?? ''}`;
  const copia = (lista) => lista.map((x) => ({ ...x })); // quien la ordene o la cambie no altera la caché
  if (cache.has(clave)) return copia(cache.get(clave));
  const prenda = prendaPorId(prendaId);
  let r;
  const propio = perfilDe(prendaId, rol);
  if (propio) r = normalizar(propio.pesos, anio).map((x) => ({ ...x, origen: `perfil ${propio.nombre}` }));
  else {
    const letra = prenda.col[rol];
    let usos = ATUENDOS.filter((a) => a.prendas.includes(prendaId));
    if (atuendo) usos = usos.filter((a) => a.id === atuendo);
    else if (anio !== undefined && anio !== null) { const cerca = usos.filter((a) => enEpoca(a.epoca, anio)); if (cerca.length) usos = cerca; }
    const acum = new Map();
    for (const a of usos) {
      const ids = (a.paleta[letra] ?? []).filter((id) => disponible(id, anio));
      const validos = ids.length ? ids : (a.paleta[letra] ?? []);
      for (const id of validos) acum.set(id, (acum.get(id) ?? 0) + 1 / usos.length / validos.length);
    }
    r = acum.size ? normalizar([...acum.entries()], anio).map((x) => ({ ...x, origen: 'atuendo' })) : [];
  }
  cache.set(clave, r);
  return copia(r);
}

/** Todos los roles de color de una prenda: { principal: [...], secundario: [...], ... } (solo los que tienen datos). */
export function catalogoColores(prendaId, opc = {}) {
  const prenda = prendaPorId(prendaId);
  const out = {};
  for (const rol of Object.keys(prenda.col)) {
    const d = distribucionColor(prendaId, rol, opc);
    if (d.length) out[rol] = d;
  }
  return out;
}

/**
 * Elige un color del perfil propio de la prenda (null si no tiene perfil para ese rol).
 * `preferidos`: ids de tintes que el atuendo ya usa; pesan `refuerzo` veces más.
 */
export function muestrearColor(prendaId, rol, azar, { anio, preferidos = [], refuerzo = 2.5 } = {}) {
  const propio = perfilDe(prendaId, rol);
  if (!propio) return null;
  const elegido = sortear(normalizar(propio.pesos, anio), azar, preferidos, refuerzo);
  return { id: elegido.id, nombre: elegido.nombre, hex: elegido.hex, pct: elegido.pct };
}

/**
 * Elige un color para cualquier prenda: del perfil propio si lo tiene y, si no, del reparto derivado de los atuendos
 * que la llevan (para vestir una prenda suelta, sin atuendo). Devuelve null si la prenda no tiene colores para ese papel.
 */
export function muestrearColorLibre(prendaId, rol, azar, { anio, preferidos = [], refuerzo = 2.5 } = {}) {
  const lista = distribucionColor(prendaId, rol, { anio });
  if (!lista.length) return null;
  const elegido = sortear(lista, azar, preferidos, refuerzo);
  return { id: elegido.id, nombre: elegido.nombre, hex: elegido.hex, pct: elegido.pct, origen: elegido.origen };
}
